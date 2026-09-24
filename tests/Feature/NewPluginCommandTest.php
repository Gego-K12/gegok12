<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Models\Plugin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Tests for the NewPlugin command improvements in v1.1.0
 *
 * Covers:
 * - Seeder autoload in composer.json
 * - Namespace field in plugin.json
 * - Repository and homepage fields
 * - Service provider seeder publishing
 * - Directory structure
 */
class NewPluginCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a siteadmin user for the command
        User::factory()->create([
            'id' => 1,
            'usergroup_id' => User::SITEADMIN_USERGROUP_ID,
        ]);
    }

    public function test_generated_composer_json_includes_seeder_autoload()
    {
        $pluginPath = base_path('custompackages/gegok12/test-plugin-seeds');

        if (is_dir($pluginPath)) {
            File::deleteDirectory($pluginPath);
        }

        Artisan::call('gegok12:newPlugin', [], $this->createInputProvider([
            'test-plugin-seeds',
            'Test Plugin Seeds',
            'gegok12',
            '1.0.0',
            'Test plugin with seeds',
            'Test Author',
            'test@example.com',
            'MIT',
            '',
            '',
            ['admin'],
            'yes',
            'no',
            'no',
            'no',
            'no',
            'no',
            '1',
        ]));

        $composerJson = json_decode(
            File::get("{$pluginPath}/composer.json"),
            true
        );

        $this->assertArrayHasKey('Gegok12\\TestPluginSeeds\\Database\\Seeders\\',
            $composerJson['autoload']['psr-4']);
    }

    public function test_generated_plugin_json_includes_namespace_field()
    {
        $pluginPath = base_path('custompackages/gegok12/test-plugin-ns');

        if (is_dir($pluginPath)) {
            File::deleteDirectory($pluginPath);
        }

        Artisan::call('gegok12:newPlugin', [], $this->createInputProvider([
            'test-plugin-ns',
            'Test Plugin NS',
            'gegok12',
            '1.0.0',
            'Test plugin namespace',
            'Test Author',
            '',
            'MIT',
            '',
            '',
            ['admin'],
            'yes',
            'no',
            'no',
            'no',
            'no',
            'no',
            '1',
        ]));

        $pluginJson = json_decode(
            File::get("{$pluginPath}/plugin.json"),
            true
        );

        $this->assertArrayHasKey('namespace', $pluginJson);
        $this->assertEquals('Gegok12\\TestPluginNs', $pluginJson['namespace']);
    }

    public function test_generated_plugin_json_includes_repository_field()
    {
        $pluginPath = base_path('custompackages/gegok12/test-plugin-repo');

        if (is_dir($pluginPath)) {
            File::deleteDirectory($pluginPath);
        }

        Artisan::call('gegok12:newPlugin', [], $this->createInputProvider([
            'test-plugin-repo',
            'Test Plugin Repo',
            'gegok12',
            '1.0.0',
            'Test plugin repo',
            'Test Author',
            '',
            'MIT',
            '',
            '',
            ['admin'],
            'yes',
            'no',
            'no',
            'no',
            'no',
            'no',
            '1',
        ]));

        $pluginJson = json_decode(
            File::get("{$pluginPath}/plugin.json"),
            true
        );

        $this->assertArrayHasKey('repository', $pluginJson);
        $this->assertStringContainsString('github.com', $pluginJson['repository']);
        $this->assertStringContainsString('TestPluginRepo', $pluginJson['repository']);
    }

    public function test_generated_plugin_json_includes_homepage_field()
    {
        $pluginPath = base_path('custompackages/gegok12/test-plugin-home');

        if (is_dir($pluginPath)) {
            File::deleteDirectory($pluginPath);
        }

        Artisan::call('gegok12:newPlugin', [], $this->createInputProvider([
            'test-plugin-home',
            'Test Plugin Home',
            'gegok12',
            '1.0.0',
            'Test plugin homepage',
            'Test Author',
            '',
            'MIT',
            '',
            '',
            ['admin'],
            'yes',
            'no',
            'no',
            'no',
            'no',
            'no',
            '1',
        ]));

        $pluginJson = json_decode(
            File::get("{$pluginPath}/plugin.json"),
            true
        );

        $this->assertArrayHasKey('homepage', $pluginJson);
        $this->assertStringContainsString('github.com', $pluginJson['homepage']);
    }

    public function test_generated_plugin_json_includes_service_provider_field()
    {
        $pluginPath = base_path('custompackages/gegok12/test-plugin-sp');

        if (is_dir($pluginPath)) {
            File::deleteDirectory($pluginPath);
        }

        Artisan::call('gegok12:newPlugin', [], $this->createInputProvider([
            'test-plugin-sp',
            'Test Plugin SP',
            'gegok12',
            '1.0.0',
            'Test plugin service provider',
            'Test Author',
            '',
            'MIT',
            '',
            '',
            ['admin'],
            'yes',
            'no',
            'no',
            'no',
            'no',
            'no',
            '1',
        ]));

        $pluginJson = json_decode(
            File::get("{$pluginPath}/plugin.json"),
            true
        );

        $this->assertArrayHasKey('service_provider', $pluginJson);
        $this->assertNotEmpty($pluginJson['service_provider']);
    }

    public function test_seeder_directory_is_created()
    {
        $pluginPath = base_path('custompackages/gegok12/test-plugin-dirs');

        if (is_dir($pluginPath)) {
            File::deleteDirectory($pluginPath);
        }

        Artisan::call('gegok12:newPlugin', [], $this->createInputProvider([
            'test-plugin-dirs',
            'Test Plugin Dirs',
            'gegok12',
            '1.0.0',
            'Test plugin directories',
            'Test Author',
            '',
            'MIT',
            '',
            '',
            ['admin'],
            'yes',
            'no',
            'no',
            'no',
            'no',
            'no',
            '1',
        ]));

        $this->assertTrue(is_dir("{$pluginPath}/database/seeders"));
        $this->assertTrue(File::exists("{$pluginPath}/database/seeders/.gitkeep"));
    }

    public function test_service_provider_includes_seeder_publishing()
    {
        $pluginPath = base_path('custompackages/gegok12/test-plugin-spub');

        if (is_dir($pluginPath)) {
            File::deleteDirectory($pluginPath);
        }

        Artisan::call('gegok12:newPlugin', [], $this->createInputProvider([
            'test-plugin-spub',
            'Test Plugin SPub',
            'gegok12',
            '1.0.0',
            'Test plugin seeder publishing',
            'Test Author',
            '',
            'MIT',
            '',
            '',
            ['admin'],
            'yes',
            'no',
            'no',
            'no',
            'no',
            'no',
            '1',
        ]));

        $serviceProviderPath = "{$pluginPath}/src/TestPluginSpubServiceProvider.php";
        $content = File::get($serviceProviderPath);

        $this->assertStringContainsString('database/seeders', $content);
        $this->assertStringContainsString('Publish Seeders', $content);
        $this->assertStringContainsString("'test-plugin-spub-seeders'", $content);
    }

    public function test_composer_json_includes_description()
    {
        $pluginPath = base_path('custompackages/gegok12/test-plugin-desc');

        if (is_dir($pluginPath)) {
            File::deleteDirectory($pluginPath);
        }

        Artisan::call('gegok12:newPlugin', [], $this->createInputProvider([
            'test-plugin-desc',
            'Test Plugin Desc',
            'gegok12',
            '1.0.0',
            'This is a test plugin description',
            'Test Author',
            '',
            'MIT',
            '',
            '',
            ['admin'],
            'yes',
            'no',
            'no',
            'no',
            'no',
            'no',
            '1',
        ]));

        $composerJson = json_decode(
            File::get("{$pluginPath}/composer.json"),
            true
        );

        $this->assertArrayHasKey('description', $composerJson);
        $this->assertEquals('This is a test plugin description', $composerJson['description']);
    }

    public function test_generated_files_are_valid_json()
    {
        $pluginPath = base_path('custompackages/gegok12/test-plugin-valid');

        if (is_dir($pluginPath)) {
            File::deleteDirectory($pluginPath);
        }

        Artisan::call('gegok12:newPlugin', [], $this->createInputProvider([
            'test-plugin-valid',
            'Test Plugin Valid',
            'gegok12',
            '1.0.0',
            'Test plugin valid json',
            'Test Author',
            '',
            'MIT',
            '',
            '',
            ['admin'],
            'yes',
            'no',
            'no',
            'no',
            'no',
            'no',
            '1',
        ]));

        // Try to decode JSON files
        $composerJson = json_decode(File::get("{$pluginPath}/composer.json"), true);
        $pluginJson = json_decode(File::get("{$pluginPath}/plugin.json"), true);

        $this->assertIsArray($composerJson);
        $this->assertIsArray($pluginJson);
    }

    /**
     * Create a mock input provider for the console command
     */
    private function createInputProvider(array $inputs)
    {
        $input = new \Symfony\Component\Console\Input\StringInput('');
        $input->setInteractive(true);

        // Create a stream with all inputs
        $stream = fopen('php://memory', 'r+', false);
        fwrite($stream, implode("\n", $inputs) . "\n");
        rewind($stream);

        return $stream;
    }
}
