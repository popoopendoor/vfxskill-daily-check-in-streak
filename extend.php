<?php

use Flarum\Api\Context;
use Flarum\Api\Resource\ForumResource;
use Flarum\Api\Resource\UserResource;
use Flarum\Api\Schema;
use Flarum\Extend;
use Flarum\User\Event\Saving;
use Flarum\User\User;
use Yuyuko233\VfxskillDailyCheckInStreak\Access\UserPolicy;
use Yuyuko233\VfxskillDailyCheckInStreak\Api\AddUserCheckinAttributes;
use Yuyuko233\VfxskillDailyCheckInStreak\Listener\DoCheckin;
use Yuyuko233\VfxskillDailyCheckInStreak\Support\SettingsKeys;
use Yuyuko233\VfxskillDailyCheckInStreak\Support\StreakRewardRules;

$extend = [
    (new Extend\Frontend('admin'))->js(__DIR__.'/js/dist/admin.js')->css(__DIR__.'/less/admin.less'),
    (new Extend\Frontend('forum'))->js(__DIR__.'/js/dist/forum.js')->css(__DIR__.'/less/forum.less'),

    (new Extend\Locales(__DIR__.'/locale')),

    (new Extend\Policy())->modelPolicy(User::class, UserPolicy::class),

    (new Extend\Event())->listen(Saving::class, [DoCheckin::class, 'checkinSaved']),
    (new Extend\ApiResource(UserResource::class))->fields(AddUserCheckinAttributes::class),
    (new Extend\Settings())
        ->default(SettingsKeys::LEGACY_REWARD_MONEY, 0)
        ->default(SettingsKeys::STREAK_REWARD_RULES, StreakRewardRules::defaults()->toJson())
        ->default(SettingsKeys::AUTO_CHECK_IN, 0)
        ->default(SettingsKeys::AUTO_CHECK_IN_DELAY, 0)
        ->default(SettingsKeys::TIMEZONE, 0)
        ->default(SettingsKeys::SUCCESS_PROMPT_TYPE, 0)
        ->default(SettingsKeys::SUCCESS_PROMPT_TEXT, '')
        ->default(SettingsKeys::SUCCESS_PROMPT_REWARD_TEXT, 'Gained [reward] reward')
        ->serializeToForum('forumCheckinRewardMoney', SettingsKeys::LEGACY_REWARD_MONEY, static fn ($value): float => (float) ($value ?? 0))
        ->serializeToForum('forumCheckinStreakRewardRules', SettingsKeys::STREAK_REWARD_RULES, static function ($raw): array {
            return StreakRewardRules::fromJson($raw)->toArray();
        })
        ->serializeToForum('forumAutoCheckin', SettingsKeys::AUTO_CHECK_IN, static fn ($value): int => (int) ($value ?? 0))
        ->serializeToForum('forumAutoCheckinDelay', SettingsKeys::AUTO_CHECK_IN_DELAY, static fn ($value): int => (int) ($value ?? 0))
        ->serializeToForum('forumCheckinTimeZone', SettingsKeys::TIMEZONE, static fn ($value): int => (int) ($value ?? 0))
        ->serializeToForum('forumCheckinSuccessPromptType', SettingsKeys::SUCCESS_PROMPT_TYPE, static fn ($value): int => (int) ($value ?? 0))
        ->serializeToForum('forumCheckinSuccessPromptText', SettingsKeys::SUCCESS_PROMPT_TEXT, static fn ($value): string => (string) ($value ?? ''))
        ->serializeToForum('forumCheckinSuccessPromptRewardText', SettingsKeys::SUCCESS_PROMPT_REWARD_TEXT, static fn ($value): string => (string) ($value ?? '')),

    (new Extend\ApiResource(ForumResource::class))
        ->fields(static fn (): array => [
            Schema\Boolean::make('allowCheckIn')
                ->get(static fn (object $model, Context $context): bool => $context->getActor()->hasPermission('checkin.allowCheckIn')),
        ]),
];

return $extend;
