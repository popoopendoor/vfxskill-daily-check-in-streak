<?php

namespace Yuyuko233\VfxskillDailyCheckInStreak\Api;

use DateTimeInterface;
use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\User;
use Yuyuko233\VfxskillDailyCheckInStreak\Support\SettingsKeys;
use Yuyuko233\VfxskillDailyCheckInStreak\Support\StreakRewardRules;

final class AddUserCheckinAttributes
{
    public function __construct(private SettingsRepositoryInterface $settings)
    {
    }

    /**
     * @return array<int, Schema\Attribute>
     */
    public function __invoke(): array
    {
        $canWriteCheckin = static fn (User $user, Context $context): bool => $context->updating()
            && $context->getActor()->can('checkin.allowCheckIn', $user);

        return [
            Schema\Str::make('lastCheckinTime')
                ->nullable()
                ->get(fn (User $user): ?string => $this->attributesFor($user)['lastCheckinTime']),
            Schema\Integer::make('totalContinuousCheckIn')
                ->writable($canWriteCheckin)
                ->set(static fn () => null)
                ->save(static fn () => null)
                ->get(fn (User $user): int => $this->attributesFor($user)['totalContinuousCheckIn']),
            Schema\Number::make('lastCheckinRewardMoney')
                ->get(fn (User $user): float => $this->attributesFor($user)['lastCheckinRewardMoney']),
            Schema\Number::make('nextCheckinRewardMoney')
                ->get(fn (User $user): float => $this->attributesFor($user)['nextCheckinRewardMoney']),
            Schema\Arr::make('checkInCompatibleExtensions')
                ->get(fn (User $user): array => $this->attributesFor($user)['checkInCompatibleExtensions']),
            Schema\Boolean::make('canCheckin')
                ->writable($canWriteCheckin)
                ->set(static fn () => null)
                ->save(static fn () => null)
                ->get(fn (User $user): bool => $this->attributesFor($user)['canCheckin']),
            Schema\Boolean::make('canCheckinContinuous')
                ->get(fn (User $user): bool => $this->attributesFor($user)['canCheckinContinuous']),
        ];
    }

    /**
     * @return array{
     *     lastCheckinTime: ?string,
     *     totalContinuousCheckIn: int,
     *     lastCheckinRewardMoney: float,
     *     nextCheckinRewardMoney: float,
     *     checkInCompatibleExtensions: array<int, string>,
     *     canCheckin: bool,
     *     canCheckinContinuous: bool
     * }
     */
    public function attributesFor(User $user, ?int $nowTimestamp = null): array
    {
        $lastCheckinTime = $this->normalizeLastCheckinTime($user->last_checkin_time ?? null);
        $timeDifference = $this->hoursUntilTodayEndsFromLastCheckin($lastCheckinTime, $nowTimestamp);

        $canCheckin = $lastCheckinTime === null ? true : $timeDifference >= 24;
        $canCheckinContinuous = $lastCheckinTime !== null && $timeDifference >= 0 && $timeDifference < 48;

        return [
            'lastCheckinTime' => $lastCheckinTime,
            'totalContinuousCheckIn' => (int) $user->total_continuous_checkin_count,
            'lastCheckinRewardMoney' => $canCheckin ? 0.0 : $this->rewardMoneyForDays((int) $user->total_continuous_checkin_count),
            'nextCheckinRewardMoney' => $this->nextRewardMoney($user, $canCheckinContinuous),
            'checkInCompatibleExtensions' => $this->compatibleExtensions(),
            'canCheckin' => $canCheckin,
            'canCheckinContinuous' => $canCheckinContinuous,
        ];
    }

    private function nextRewardMoney(User $user, bool $canCheckinContinuous): float
    {
        $currentDays = (int) $user->total_continuous_checkin_count;
        $nextDays = $canCheckinContinuous ? $currentDays + 1 : 1;

        return $this->rewardMoneyForDays($nextDays);
    }

    private function rewardMoneyForDays(int $continuousDays): float
    {
        return StreakRewardRules::fromJson($this->settings->get(SettingsKeys::STREAK_REWARD_RULES))->rewardForDay($continuousDays);
    }

    /**
     * @return array<int, string>
     */
    private function compatibleExtensions(): array
    {
        $enabled = json_decode((string) $this->settings->get('extensions_enabled', '[]'), true);

        if (! is_array($enabled)) {
            return [];
        }

        return array_values(array_intersect(['fof-follow-tags'], $enabled));
    }

    private function normalizeLastCheckinTime(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function hoursUntilTodayEndsFromLastCheckin(?string $lastCheckinTime, ?int $nowTimestamp = null): float
    {
        $timezone = (int) $this->settings->get(SettingsKeys::TIMEZONE, 0);
        $currentTime = ($nowTimestamp ?? time()) + $timezone * 60 * 60;
        $lastTimestamp = $lastCheckinTime === null ? 0 : strtotime($lastCheckinTime);

        if ($lastTimestamp === false) {
            $lastTimestamp = 0;
        }

        return (strtotime(date('Y-m-d', $currentTime).' 23:59:59') - $lastTimestamp) / 3600;
    }
}
