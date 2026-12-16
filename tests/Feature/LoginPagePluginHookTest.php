<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Models\Plugin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The login page renders the guest ("web" portal) after-content hook below
 * the login card, so deployment-specific extras (e.g. the demo site's
 * credentials panel) live in a plugin instead of core.
 */
class LoginPagePluginHookTest extends TestCase
{
    use RefreshDatabase;

    private string $viewDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->viewDir = resource_path('views/plugins/e2eloginhook/web');
        @mkdir($this->viewDir, 0755, true);
        file_put_contents($this->viewDir.'/after-content.blade.php', '<div id="e2e-login-after">LOGIN-AFTER-MARKER</div>');
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->viewDir.'/*'));
        @rmdir($this->viewDir);
        @rmdir(dirname($this->viewDir));

        parent::tearDown();
    }

    private function makePlugin(array $overrides = []): Plugin
    {
        return Plugin::create(array_merge([
            'slug' => 'e2eloginhook',
            'name' => 'E2E Login Hook',
            'version' => '1.0.0',
            'source_type' => 'git',
            'source_ref' => 'https://example.com/repo.git',
            'composer_package' => 'gegok12/e2e-login-hook',
            'provider_class' => 'Gegok12\\E2eLoginHook\\E2eLoginHookServiceProvider',
            'portal' => 'web',
            'status' => 'installed',
            'has_after_content' => true,
            'requested_by' => User::factory()->create()->id,
        ], $overrides));
    }

    public function test_web_after_content_hook_renders_below_the_login_form()
    {
        $this->makePlugin();

        $this->get('/login')
            ->assertOk()
            ->assertSeeInOrder(['id="login"', 'LOGIN-AFTER-MARKER'], false);
    }

    public function test_hook_does_not_render_for_a_plugin_targeting_another_portal()
    {
        $this->makePlugin(['portal' => 'admin']);

        $this->get('/login')->assertOk()->assertDontSee('LOGIN-AFTER-MARKER');
    }

    public function test_hook_does_not_render_when_the_plugin_is_not_installed()
    {
        $this->makePlugin(['status' => 'staged']);

        $this->get('/login')->assertOk()->assertDontSee('LOGIN-AFTER-MARKER');
    }

    public function test_login_page_has_no_demo_content_by_default()
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(__('Forgot Your Password?'))
            ->assertDontSee('Demo Passwords')
            ->assertDontSee('LOGIN-AFTER-MARKER');
    }

    public function test_login_page_still_renders_when_plugins_table_is_missing()
    {
        Schema::drop('plugins');

        $this->get('/login')->assertOk()->assertSee('id="login"', false);
    }
}
