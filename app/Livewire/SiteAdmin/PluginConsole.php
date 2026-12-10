<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\SiteAdmin;

use App\Models\Plugin;
use Livewire\Component;

/**
 * Class PluginConsole
 *
 * Platform-operator screen (siteadmin only) listing every staged/installed
 * plugin and its status. Staging a new install lives on its own page/
 * component (StagePluginInstall, at /plugins/stage) — this one is
 * list-only.
 */
class PluginConsole extends Component
{
    public function render()
    {
        return view('livewire.site-admin.plugin-console', [
            'plugins' => Plugin::orderBy('id', 'desc')->get(),
        ]);
    }

    /**
     * Stage an uninstall: composer remove, un-wire routes, un-patch
     * custom_addon.js, remove the extracted custompackages/ folder (zip
     * only). Does NOT touch the plugin's own database tables/data. Actual
     * execution happens later in gego:processplugininstalls, same as
     * install — never runs synchronously in this web request.
     */
    public function uninstall($pluginId)
    {
        $plugin = Plugin::find($pluginId);

        if (! $plugin || $plugin->status !== 'installed') {
            return;
        }

        $plugin->status = 'uninstall_staged';
        $plugin->save();

        session()->flash('successmessage', "Uninstall staged for '{$plugin->slug}' — it will be processed within a minute.");
    }

    /**
     * Delete a plugin record entirely — use this to remove failed/staged
     * installations before retrying. Only allows deletion of staged, failed,
     * or uninstalled plugins (not active installs). Also cleans up extracted
     * files and composer entries.
     */
    public function delete($pluginId)
    {
        $plugin = Plugin::find($pluginId);

        if (! $plugin) {
            session()->flash('errormessage', 'Plugin not found.');

            return;
        }

        if (! in_array($plugin->status, ['staged', 'failed', 'uninstalled'])) {
            session()->flash('errormessage', "Cannot delete plugin with status '{$plugin->status}'.");

            return;
        }

        $slug = $plugin->slug;

        // Only a zip install's folder is ours to delete: it was extracted from
        // the upload. A path install's custompackages/{vendor}/{slug} is the
        // developer's own working copy (gegok12:newPlugin) and must survive.
        // Same rule as PluginInstaller::removeExtractedSource().
        if ($plugin->source_type === 'zip') {
            $this->removeExtractedFiles($slug);
        }

        // Remove composer repository entry
        $this->removeComposerRepository($slug);

        // Delete database record
        $plugin->delete();

        session()->flash('successmessage', "Plugin '{$slug}' deleted successfully (files and composer entries cleaned up).");
    }

    private function removeExtractedFiles(string $slug): void
    {
        foreach (glob(base_path("custompackages/*/{$slug}"), GLOB_ONLYDIR) ?: [] as $dir) {
            $this->deleteDirectory($dir);
        }
    }

    private function removeComposerRepository(string $slug): void
    {
        $composerPath = base_path('composer.json');
        if (! file_exists($composerPath)) {
            return;
        }

        $composer = json_decode(file_get_contents($composerPath), true);
        if (empty($composer['repositories'])) {
            return;
        }

        $composer['repositories'] = array_values(array_filter(
            $composer['repositories'],
            function ($r) use ($slug) {
                $url = $r['url'] ?? '';
                // Remove any repository path containing the plugin slug
                return ! preg_match('#custompackages/[^/]+/'.preg_quote($slug, '#').'$#', $url);
            }
        ));

        if (empty($composer['repositories'])) {
            unset($composer['repositories']);
        }

        file_put_contents($composerPath, json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        foreach (new \FilesystemIterator($dir) as $item) {
            $item->isDir() ? $this->deleteDirectory($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($dir);
    }
}
