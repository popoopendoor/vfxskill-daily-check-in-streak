<?php

namespace Yuyuko233\VfxskillDailyCheckInStreak\Tests\Unit\Extension;

use PHPUnit\Framework\TestCase;

final class ExtendConfigTest extends TestCase
{
    public function test_extend_registers_flarum2_api_resources_assets_settings_and_listener(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3).'/extend.php');

        $this->assertIsString($source);
        $this->assertStringContainsString('Yuyuko233\\VfxskillDailyCheckInStreak\\Listener\\DoCheckin', $source);
        $this->assertStringContainsString("->js(__DIR__.'/js/dist/admin.js')", $source);
        $this->assertStringContainsString("->css(__DIR__.'/less/admin.less')", $source);
        $this->assertStringContainsString("->js(__DIR__.'/js/dist/forum.js')", $source);
        $this->assertStringContainsString('new Extend\\ApiResource(UserResource::class)', $source);
        $this->assertStringContainsString('new Extend\\ApiResource(ForumResource::class)', $source);
        $this->assertStringNotContainsString('ApiSerializer', $source);
        $this->assertStringContainsString('SettingsKeys::STREAK_REWARD_RULES', $source);
        $this->assertStringContainsString("hasPermission('checkin.allowCheckIn')", str_replace(' ', '', $source));
    }

    public function test_admin_initializer_uses_flarum2_admin_extender_and_final_extension_id(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3).'/js/src/admin/index.js');
        $entrySource = file_get_contents(dirname(__DIR__, 3).'/js/admin.js');

        $this->assertIsString($source);
        $this->assertIsString($entrySource);
        $this->assertStringContainsString("export * from './src/admin';", $entrySource);
        $this->assertStringContainsString("const EXTENSION_ID = 'yuyuko233-vfxskill-daily-check-in-streak'", $source);
        $this->assertStringContainsString('new Extend.Admin(EXTENSION_ID)', $source);
        $this->assertStringNotContainsString('app.extensionData', $source);
        $this->assertStringContainsString('streakRewardRules', $source);
        $this->assertStringContainsString('renderStreakRewardRuleEditor', $source);
        $this->assertStringContainsString('addRewardRule', $source);
        $this->assertStringContainsString('add-reward-rule', $source);
        $this->assertStringContainsString('removeRewardRule', $source);
        $this->assertStringContainsString('remove-reward-rule', $source);
        $this->assertStringContainsString('type="number"', $source);
        $this->assertStringContainsString('minDay', $source);
        $this->assertStringContainsString('amount', $source);
        $this->assertStringContainsString('reward-rule-day', $source);
        $this->assertStringContainsString('reward-rule-amount', $source);
        $this->assertStringNotContainsString('<textarea', $source);
    }

    public function test_forum_bundle_uses_flarum2_index_sidebar_and_non_compat_imports(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3).'/js/src/forum/index.js');
        $entrySource = file_get_contents(dirname(__DIR__, 3).'/js/forum.js');

        $this->assertIsString($source);
        $this->assertIsString($entrySource);
        $this->assertStringContainsString("export * from './src/forum';", $entrySource);
        $this->assertStringContainsString("import IndexSidebar from 'flarum/forum/components/IndexSidebar';", $source);
        $this->assertStringContainsString("extend(IndexSidebar.prototype, 'items'", $source);
        $this->assertStringNotContainsString("from 'flarum/extend'", $source);
        $this->assertStringNotContainsString("from 'flarum/components/", $source);
    }
}
