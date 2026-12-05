<?php

namespace Yuyuko233\VfxskillDailyCheckInStreak\Tests\Unit\Api;

use Carbon\Carbon;
use Flarum\Api\Schema;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\User;
use PHPUnit\Framework\TestCase;
use Yuyuko233\VfxskillDailyCheckInStreak\Access\UserPolicy;
use Yuyuko233\VfxskillDailyCheckInStreak\Api\AddUserCheckinAttributes;
use Yuyuko233\VfxskillDailyCheckInStreak\Support\SettingsKeys;

final class AddUserCheckinAttributesTest extends TestCase
{
    public function test_exposes_all_expected_user_resource_schema_fields_with_noop_setters(): void
    {
        $provider = new AddUserCheckinAttributes(new ApiFakeSettings());
        $fields = [];

        foreach ($provider() as $field) {
            $fields[$field->name] = $field;
        }

        $this->assertSame([
            'lastCheckinTime',
            'totalContinuousCheckIn',
            'lastCheckinRewardMoney',
            'nextCheckinRewardMoney',
            'checkInCompatibleExtensions',
            'canCheckin',
            'canCheckinContinuous',
        ], array_keys($fields));

        $this->assertInstanceOf(Schema\Str::class, $fields['lastCheckinTime']);
        $this->assertTrue($fields['lastCheckinTime']->nullable);
        $this->assertInstanceOf(Schema\Integer::class, $fields['totalContinuousCheckIn']);
        $this->assertNotNull($fields['totalContinuousCheckIn']->writable);
        $this->assertNotNull($fields['totalContinuousCheckIn']->setter);
        $this->assertInstanceOf(Schema\Boolean::class, $fields['canCheckin']);
        $this->assertNotNull($fields['canCheckin']->writable);
        $this->assertNotNull($fields['canCheckin']->setter);

        $user = new User();
        $user->total_continuous_checkin_count = 4;
        ($fields['totalContinuousCheckIn']->setter)($user, 999);
        ($fields['canCheckin']->setter)($user, false);

        $this->assertSame(4, $user->total_continuous_checkin_count);
        $this->assertArrayNotHasKey('can_checkin', $user->getAttributes());
    }

    public function test_computes_streak_attributes_across_same_day_next_day_and_broken_streak(): void
    {
        $provider = new AddUserCheckinAttributes(new ApiFakeSettings([
            'extensions_enabled' => json_encode(['flarum-tags', 'fof-follow-tags']),
        ]));

        $user = new User();
        $user->last_checkin_time = '2026-05-30 20:00:00';
        $user->total_continuous_checkin_count = 2;

        $sameDay = $provider->attributesFor($user, strtotime('2026-05-30 22:00:00'));
        $this->assertFalse($sameDay['canCheckin']);
        $this->assertTrue($sameDay['canCheckinContinuous']);
        $this->assertSame(1.0, $sameDay['lastCheckinRewardMoney']);
        $this->assertSame(2.0, $sameDay['nextCheckinRewardMoney']);
        $this->assertSame(['fof-follow-tags'], $sameDay['checkInCompatibleExtensions']);

        $nextDay = $provider->attributesFor($user, strtotime('2026-05-31 08:00:00'));
        $this->assertTrue($nextDay['canCheckin']);
        $this->assertTrue($nextDay['canCheckinContinuous']);
        $this->assertSame(0.0, $nextDay['lastCheckinRewardMoney']);
        $this->assertSame(2.0, $nextDay['nextCheckinRewardMoney']);

        $brokenStreak = $provider->attributesFor($user, strtotime('2026-06-01 00:00:01'));
        $this->assertTrue($brokenStreak['canCheckin']);
        $this->assertFalse($brokenStreak['canCheckinContinuous']);
        $this->assertSame(1.0, $brokenStreak['nextCheckinRewardMoney']);
    }

    public function test_user_policy_blocks_suspended_user_under_carbon3(): void
    {
        $policy = new UserPolicy();
        $actor = new PolicyTestUser(7, true);
        $activeTarget = new PolicyTestUser(7, true);
        $suspendedTarget = new PolicyTestUser(7, true);
        $suspendedTarget->suspended_until = Carbon::now()->addHour();

        $this->assertTrue($policy->can($actor, 'checkin.allowCheckIn', $activeTarget));
        $this->assertFalse($policy->can($actor, 'checkin.allowCheckIn', $suspendedTarget));
        $this->assertNull($policy->can($actor, 'other.ability', $activeTarget));
    }
}

final class PolicyTestUser extends User
{
    public function __construct(int $id = 0, private bool $permitted = false)
    {
        parent::__construct();

        $this->id = $id;
    }

    public function hasPermission(string $permission): bool
    {
        return $permission === 'checkin.allowCheckIn' && $this->permitted;
    }
}

final class ApiFakeSettings implements SettingsRepositoryInterface
{
    public function __construct(private array $values = [])
    {
        $this->values += [
            SettingsKeys::STREAK_REWARD_RULES => '[{"minDay":1,"amount":1},{"minDay":3,"amount":2}]',
        ];
    }

    public function all(): array
    {
        return $this->values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->values[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->values[$key] = $value;
    }

    public function delete(string $keyLike): void
    {
        unset($this->values[$keyLike]);
    }
}
