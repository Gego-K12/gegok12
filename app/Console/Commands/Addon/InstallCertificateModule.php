<?php

namespace App\Console\Commands\Addon;

use App\Models\Plugin;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Log;

class InstallCertificateModule extends Command
{
    protected $signature = 'module:install-certificate';

    protected $description = 'Installs a custom module from a private Git repository';

    public function handle()
    {
        try {

            // Step 1: Get options or prompt
            // $repo = $this->ask('Enter the repository URL');
            // $package = $this->ask('Enter the composer package name');
            $username = $this->ask('Enter your Git username');
            $token = $this->secret('Enter your Git token');
            $repo = 'https://github.com/gego-k12/certificate.git';
            //$package = 'gegok12/certificate:v1.0.x-dev';
            $package = 'gegok12/certificate:dev-main';

            // Step 2: Validate
            $validator = Validator::make([
                // 'repo' => $repo,
                // 'package' => $package,
                'username' => $username,
                'token' => $token,
            ], [
                //  'repo' => ['required', 'url'],
                // 'package' => ['required', 'string'],
                'username' => ['required', 'string'],
                'token' => ['required', 'string'],
            ], [
                // 'repo.required' => 'The repository URL is required.',
                // 'repo.url' => 'The repository URL must be a valid URL.',
                // 'package.required' => 'The package name is required.',
                'username.required' => 'Git username is required.',
                'token.required' => 'Git token is required.',
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $this->error($error);
                }

                return Command::FAILURE;
            }

            /* if (!$repo || !$package || !$username || !$token) {
                 $this->error('Missing one or more required options.');
                 return 1;
             }*/

            // Step 1: Configure global Composer auth
            $cmd = "composer config --global github-oauth.github.com {$token}";
            exec($cmd, $output, $status);
            if ($status !== 0) {
                $this->error('Failed to configure Composer auth: '.implode("\n", $output));

                return 1;
            }

            // Step 2: Add repository to composer.json
            $parsed = parse_url($repo);
            $authUrl = "{$parsed['scheme']}://{$parsed['host']}{$parsed['path']}";
            $composerPath = base_path('composer.json');
            $composer = json_decode(file_get_contents($composerPath), true);

            $alreadyExists = collect($composer['repositories'] ?? [])->contains(fn ($r) => $r['url'] === $repo);
            if (! $alreadyExists) {
                $composer['repositories'][] = ['type' => 'vcs', 'url' => $authUrl];
                file_put_contents($composerPath, json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                $this->info('Added repository to composer.json');
            }

            // Step 3: Install package
            exec("composer require {$package}", $output, $status);
            if ($status !== 0) {
                $this->error('Composer require failed: '.implode("\n", $output));

                return 1;
            }
            $this->info("Package installed: {$package}");

            // Step 4: Publish assets
            foreach (['certificate-routes', 'certificate-components', 'certificate-views', 'certificate-migrations', 'certificate-config'] as $tag) {
                // Artisan::call('vendor:publish', ['--tag' => $tag, '--force' => true]);
                exec("php artisan vendor:publish --tag='".$tag."' --force", $output);
                $this->info("Published: {$tag}");
            }

            // Step 5: Update route loader
            $routesPath = base_path('routes/web.php');
            $customRoutes = [
                "if (file_exists(base_path('routes/gcertificate.php'))) {\n    require base_path('routes/gcertificate.php');\n}",
            ];

            foreach ($customRoutes as $line) {
                if (! str_contains(file_get_contents($routesPath), trim($line))) {
                    file_put_contents($routesPath, "\n{$line}\n", FILE_APPEND);
                    $this->info('Appended to routes/web.php');
                }
            }

            // Step 6: Add to app.js
            // $appJsPath = resource_path('assets/js/custom_addon.js');
            // if (!str_contains(file_get_contents($appJsPath), "require('./gcertificate')")) {
            //     file_put_contents($appJsPath, file_get_contents($appJsPath) . "\nrequire('./gcertificate');\n");
            //     $this->info("Updated app.js");
            // }

            $appJsPath = resource_path('assets/js/custom_addon.js');
            if (! file_exists($appJsPath)) {
                $this->error('custom_addon.js not found!');

                return 1;
            }
            $content = file_get_contents($appJsPath);
            $importLine = "import { registerCertificate } from './gcertificate'";

            if (! str_contains($content, $importLine)) {

                if (preg_match('/^import .*$/m', $content)) {

                    $content = preg_replace(
                        '/^import .*$/m',
                        "$0\n".$importLine,
                        $content,
                        1
                    );

                } else {

                    $content = $importLine."\n\n".$content;

                }
            }

            if (! str_contains($content, 'registerCertificate(app)')) {

                $content = preg_replace(
                    '/export default function registerCustomAddon\(app\)\s*\{/',
                    "export default function registerCustomAddon(app) {\n\n    registerCertificate(app)",
                    $content
                );

            }
            file_put_contents($appJsPath, $content);
            $this->info('✔ custom_addon.js updated successfully');

            // Step 7: NPM install/build
            if ($this->confirm('Do you want to run NPM install and build?', true)) {
                exec('npm install', $npmOut, $npmStatus);
                exec('npm run dev', $devOut, $devStatus);
                $this->info('NPM build complete');
            } else {
                $this->warn('Skipped NPM install/build');
            }

            // Step 8: Migrate
            if ($this->confirm('Do you want to run database migrations?', true)) {
                exec('php artisan migrate --force', $output);
                $this->info('Database migrated');
            } else {
                $this->warn('Skipped migrations');
            }

            // Artisan::call('cache:clear');
            // Artisan::call('view:clear');
            // Artisan::call('route:clear');
            // Artisan::call('config:clear');

            // Step 9: Register in the plugin registry so the sidebar's
            // "Apps & Add-ons" hook (Plugin::cachedHook('withMenuFor', ...))
            // picks up resources/views/plugins/certificate/admin/menu.blade.php
            // -- without a row here the menu partial above is published but
            // never actually rendered. See InstallChatModule.php for the
            // same fix.
            Plugin::updateOrCreate(
                ['slug' => 'certificate'],
                [
                    'name' => 'Certificate',
                    'version' => 'dev-main',
                    'source_type' => 'git',
                    'source_ref' => $repo,
                    'composer_package' => $package,
                    'provider_class' => 'Gegok12\Certificate\CertificateServiceProvider',
                    'portal' => 'admin',
                    'has_menu' => true,
                    'status' => 'installed',
                    'requested_by' => Auth::id() ?? \App\Models\User::query()->orderBy('id')->value('id'),
                    'installed_at' => now(),
                ]
            );
            $this->info('Registered in plugin registry (sidebar menu enabled)');

            $this->info('Module installed successfully!');

            return 0;
        } catch (Exception $e) {
            Log::info($e->getMessage());
        }

    }
}
