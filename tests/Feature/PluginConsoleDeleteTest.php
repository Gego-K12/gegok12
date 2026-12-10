<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Models\Plugin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Deleting a plugin's registry entry must only remove files the installer
 * extracted itself (zip installs) and never a path install's working copy.
 */
class PluginConsoleDeleteTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = base_path('custompackages/e2evendor/e2edeleteplugin');
        @mkdir($this->dir, 0755, true);
        file_put_contents($this->dir.'/plugin.json', '{}');
    }

    protected function tearDown(): void
    {
        @unlink($this->dir.'/plugin.json');
        @rmdir($this->dir);
        @rmdir(dirname($this->dir));

        parent::tearDown();
    }

    private function makePlugin(string $sourceType): Plugin
    {
        return Plugin::create([
            'slug' => 'e2edeleteplugin',
            'name' => 'E2E Delete Plugin',
            'version' => '1.0.0',
            'source_type' => $sourceType,
            'source_ref' => 'x',
            'composer_package' => 'e2evendor/e2edeleteplugin',
            'provider_class' => 'E2e\\Provider',
            'portal' => 'admin',
            'status' => 'failed',
            'requested_by' => User::factory()->create()->id,
        ]);
    }

    private function deleteAsSiteAdmin(int $id): void
    {
        Livewire::actingAs(User::factory()->siteAdmin()->create())
            ->test('site-admin.plugin-console')
            ->call('delete', $id);
    }

    public function test_deleting_a_path_install_keeps_the_developers_working_copy()
    {
        $plugin = $this->makePlugin('path');

        $this->deleteAsSiteAdmin($plugin->id);

        $this->assertDatabaseMissing('plugins', ['id' => $plugin->id]);
        $this->assertFileExists($this->dir.'/plugin.json');
    }

    public function test_deleting_a_git_install_keeps_any_local_folder()
    {
        $plugin = $this->makePlugin('git');

        $this->deleteAsSiteAdmin($plugin->id);

        $this->assertDatabaseMissing('plugins', ['id' => $plugin->id]);
        $this->assertFileExists($this->dir.'/plugin.json');
    }

    public function test_deleting_a_zip_install_removes_its_extracted_folder()
    {
        $plugin = $this->makePlugin('zip');

        $this->deleteAsSiteAdmin($plugin->id);

        $this->assertDatabaseMissing('plugins', ['id' => $plugin->id]);
        $this->assertDirectoryDoesNotExist($this->dir);
    }

    public function test_deleting_a_missing_plugin_does_not_crash()
    {
        Livewire::actingAs(User::factory()->siteAdmin()->create())
            ->test('site-admin.plugin-console')
            ->call('delete', 999999)
            ->assertOk();
    }
}
