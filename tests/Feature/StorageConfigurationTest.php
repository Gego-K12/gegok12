<?php

namespace Tests\Feature;

use App\Traits\Common;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Issue #15: uploads failed silently on fresh installs because the storage disk was misconfigured.
 */
class StorageConfigurationTest extends TestCase
{
    private function installerEnv(): string
    {
        if (! defined('BASE_PATH')) {
            define('BASE_PATH', base_path());
        }

        require_once base_path('public/installer/includes/functions.php');

        return createEnvContent(
            ['host' => '127.0.0.1', 'port' => '3306', 'database' => 'gegok12', 'username' => 'root', 'password' => 'secret'],
            ['app_name' => 'GegoK12', 'app_url' => 'http://localhost', 'timezone' => 'Asia/Kolkata'],
        );
    }

    private function envValue(string $env, string $key): ?string
    {
        return preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', $env, $m) ? trim($m[1], "'\"") : null;
    }

    public function test_installer_env_selects_a_public_local_disk(): void
    {
        $env = $this->installerEnv();

        $disk = $this->envValue($env, 'FILESYSTEM_DISK');

        $this->assertSame('uploads', $disk);
        $this->assertSame('local', config("filesystems.disks.$disk.driver"));
        $this->assertNull($this->envValue($env, 'FILESYSTEM_DRIVER'), 'FILESYSTEM_DRIVER is not read by Laravel');
    }

    public function test_installer_env_uses_the_aws_names_the_s3_disk_reads(): void
    {
        $env = $this->installerEnv();

        foreach (['AWS_ACCESS_KEY_ID', 'AWS_SECRET_ACCESS_KEY', 'AWS_DEFAULT_REGION', 'AWS_BUCKET'] as $key) {
            $this->assertNotNull($this->envValue($env, $key), "$key missing from installer .env");
        }
    }

    public function test_env_example_selects_the_same_disk_as_the_installer(): void
    {
        $example = file_get_contents(base_path('.env.example'));

        $this->assertSame($this->envValue($this->installerEnv(), 'FILESYSTEM_DISK'), $this->envValue($example, 'FILESYSTEM_DISK'));
    }

    public function test_failed_upload_is_logged_as_an_error(): void
    {
        Storage::shouldReceive('putFile')->once()->andReturn(false);
        Log::shouldReceive('error')->once()->withArgs(fn ($message) => str_contains($message, 'File upload failed'));

        $uploader = new class
        {
            use Common;
        };

        $path = $uploader->uploadFile('1/student/avatar', UploadedFile::fake()->image('avatar.png'));

        $this->assertSame('', $path);
    }

    public function test_upload_exception_is_logged_as_an_error(): void
    {
        Storage::shouldReceive('putFile')->once()->andThrow(new \RuntimeException('S3 credentials missing'));
        Log::shouldReceive('error')->once()->withArgs(fn ($message, $context) => $context['exception'] === 'S3 credentials missing');

        $uploader = new class
        {
            use Common;
        };

        $this->assertSame('', $uploader->uploadFile('1/student/avatar', UploadedFile::fake()->image('avatar.png')));
    }
}
