# GegoK12 Plugin System — Architecture & Developer Guide

This guide explains how to build a plugin for GegoK12. It covers the
architecture, every extension point (hook), the install and uninstall
lifecycle, and the rules that keep plugins working reliably.

Key files in core:

| File | Role |
|---|---|
| `app/Models/Plugin.php` | One database row per plugin. Every hook's query and view-name convention lives here. |
| `app/Services/PluginInstaller.php` | Runs installs and uninstalls: Composer, npm, Artisan, route wiring and `custom_addon.js` patching. |
| `app/Livewire/SiteAdmin/PluginConsole.php` | The **Plugin Management** list page. |
| `app/Livewire/SiteAdmin/StagePluginInstall.php` | The page where an operator stages a new install. |
| `app/Console/Commands/ProcessPluginInstalls.php` | Scheduled command that performs staged installs and uninstalls. |
| `app/Console/Commands/Gegok12/NewPlugin.php` | Scaffolds a new plugin for local development. |
| `app/Console/Commands/Gegok12/ExtractPlugin.php` | Turns a local plugin into a standalone git repository for distribution. |

---

## 1. Overview

A plugin is a small Composer package. During development it lives at
`custompackages/{vendor}/{slug}`; it can then be installed into any GegoK12
site from a **git URL**, an **uploaded zip**, or (local development only) a
**Composer path repository**.

Once installed, a plugin hooks into predefined extension points in the host
app: sidebar menus, dashboard widgets, the admin "Tools" menu, entity detail
pages, page content and the login page. It never edits core source files.

The `plugins` table is the single source of truth for what is installed and
what it hooks into. Every hook query filters on `status = 'installed'`, so a
plugin that is staged, failed or uninstalled never renders anything.

### Install lifecycle

```
staged → installing → installed → (uninstall_staged → uninstalling → uninstalled)
                    ↘ failed                                        ↘ failed
```

Nothing heavy runs during a web request. `StagePluginInstall::stageInstall()`
only writes a row with `status = 'staged'`. The Composer, npm and migration
work happens later in the scheduled command `gego:processplugininstalls`,
which takes one staged (or `uninstall_staged`) plugin per run and passes it
to `PluginInstaller`.

**There is no automatic rollback.** If a step fails, the effects of earlier
steps (Composer changes, extracted files and so on) stay in place, and a
retry resumes from where it stopped. `prepareZipSource()` detects and resumes
a half-finished extraction for this reason.

---

## 2. Package structure

```
custompackages/{vendor}/{slug}/
├── composer.json                          # standard Composer package manifest
├── plugin.json                            # the plugin manifest (see below)
├── readme.md
├── src/
│   ├── {Slug}ServiceProvider.php          # publishes migrations, views, routes and assets
│   └── Http/Controllers/{Portal}/{Slug}Controller.php   # one per targeted portal
├── database/migrations/
├── routes/{portal}.php                    # one per targeted portal
└── resources/
    ├── views/
    │   ├── {portal}/{slug}/index.blade.php     # the plugin's own pages
    │   └── plugins/{slug}/                     # hook partials (see §5)
    └── assets/js/g{slug}.js                    # registers the plugin's Vue components
```

### composer.json

Standard Composer fields, notably `"type": "library"`,
`"minimum-stability": "dev"`, and Laravel auto-discovery under
`extra.laravel.providers`. The installer registers the package by adding a
`{"type": "path", "url": "custompackages/{vendor}/{slug}"}` entry (or a
`"vcs"` entry for git) to the **host app's** `composer.json`, not the
plugin's.

### plugin.json

The manifest every other step reads. `PluginInstaller::peekManifest()` reads
it without extracting to pre-fill the zip-upload form, `validateManifest()`
enforces the required keys at install time, and `Plugin::create()` copies
its fields into the database row.

| Key | Required? | Notes |
|---|---|---|
| `slug` | **required** | Letters, digits, dashes and underscores; must be unique |
| `name` | **required** | Display name |
| `version` | **required** | For example `1.0.0` |
| `vendor` | **required** | For example `acme`; forms `custompackages/{vendor}/{slug}` |
| `composer_package` | **required** | For example `acme/attendance-report` |
| `provider_class` | **required** | Fully qualified service provider class |
| `portal` | **required** | Array or comma-separated list of `web`, `admin`, `teacher`, `student`, `api`; a plugin can target several |
| `seeder_class` | optional | Run once with `db:seed --class=` at the end of install |
| `description`, `author_name`, `author_email`, `license`, `thumbnail`, `cover_image` | optional | Informational; not displayed anywhere yet |
| `has_menu` | optional | See §5.1 |
| `has_dashboard_widget` | optional | See §5.2 |
| `has_tools_menu` | optional | See §5.3 (Admin portal only) |
| `has_profile_tab` + `profile_tab_label` + `profile_tab_scope` | optional | See §5.4 |
| `has_before_content` / `has_after_content` | optional | See §5.5 |

How the manifest is used depends on the install source:

- **Zip:** `plugin.json` pre-fills the form at upload time and is validated
  at install time.
- **Git:** the code isn't fetched until install time, so the operator enters
  every field by hand on the stage page, and those values become the
  database row. They are not checked against the repository's
  `plugin.json`, so make sure they match.
- **Path** (`gegok12:newPlugin`): the scaffolder writes the database row and
  `plugin.json` together, so they always match.

### The service provider

A scaffolded provider's `boot()` publishes four groups:

```php
$this->publishes([__DIR__.'/../database/migrations/' => database_path('migrations')], '{slug}-migrations');
$this->publishes([__DIR__.'/../resources/views' => resource_path('views')], '{slug}-views');
$this->publishes([__DIR__.'/../routes/{portal}.php' => base_path('routes/g{slug}-{portal}.php')], '{slug}-routes'); // one line per portal
$this->publishes([__DIR__.'/../resources/assets/' => resource_path('assets')], '{slug}-components');
```

`PluginInstaller::publishAssets()` runs
`php artisan vendor:publish --provider={provider_class} --force`, so every
group is published on every install.

Published files belong to the plugin, not to core. They are listed in core's
`.gitignore` so they can't be committed by mistake; keep it that way when
you add new publish targets.

---

## 3. The install pipeline

`install()` runs these steps in order:

```php
prepareZipSource() / preparePathSource() / prepareGitSource()   // register the Composer repository
runComposerRequire()          // composer require {package}:{version}
publishAssets()               // vendor:publish --force
checkHookPartials()           // logs a warning if a declared hook's view wasn't published
wireRoutes()                  // add a require guard to routes/{portal}.php for each portal
patchCustomAddonJs()          // add an import and register call to resources/assets/js/custom_addon.js
runNpmBuild()                 // npm install && npm run prod (Laravel Mix); runs only if
                              //   custom_addon.js changed or the plugin ships
                              //   resources/assets, resources/views or package.json
runMigrations()               // php artisan migrate --force
runSeeder()                   // php artisan db:seed --class={seeder_class}, if declared
```

`uninstall()` reverses this: `runComposerRemove()` (skipped if the package
is no longer required), `removeRepositoryEntry()`, `unwireRoutes()`,
`unpatchCustomAddonJs()`, `removeExtractedSource()` (zip installs only) and
`runNpmBuild()`. **Uninstalling never touches the plugin's database tables,
data, or published views and config**, so reinstalling later finds
everything as it was.

### Route wiring

For each portal the plugin targets, `wireRoutes()` appends this guard to the
host app's `routes/{portal}.php`:

```php
if (file_exists(base_path('routes/g{slug}-{portal}.php'))) {
    require base_path('routes/g{slug}-{portal}.php');
}
```

`unwireRoutes()` removes exactly that block. It leaves an empty line where
the block was; this is harmless.

### custom_addon.js patching

The installer adds this import to `resources/assets/js/custom_addon.js`, at
the top or after the first existing import:

```js
import { register{Slug} } from './g{slug}'
```

and adds `register{Slug}(app)` as the first line inside
`registerCustomAddon(app) { ... }`. `unpatchCustomAddonJs()` removes both,
leaving an empty line as with routes.

Every plugin needs a `resources/assets/js/g{slug}.js` that exports
`register{Slug}(app)`, even if it registers nothing, because the import is
always added.

### Safety limits

- Zip uploads are limited to 50 MB uncompressed and rejected if any entry
  tries to escape the target folder (`..`, absolute paths, Windows drive
  prefixes).
- Valid portals: `web`, `admin`, `teacher`, `student`, `api`.
- Every shell step logs its full output to the plugin's log, viewable at
  `/plugins/{id}/log`.
- Deleting a staged, failed or uninstalled plugin from **Plugin Management**
  removes its database row and Composer entry. Its
  `custompackages/{vendor}/{slug}` folder is deleted only for zip installs;
  path and git installs keep their source.

---

## 4. Testing the installer

`PluginInstaller` receives a `ProcessRunner` through its constructor
(interface `App\Services\Process\ProcessRunner`, real implementation
`SymfonyProcessRunner`, bound in `AppServiceProvider::register()`), plus
optional base, storage and resource path overrides that are `null` in
production. This lets `tests/Feature/PluginInstallerTest.php` replace every
shell command with `Tests\Support\FakeProcessRunner` and write to a
temporary folder instead of the real project.

You only need this if you are changing `PluginInstaller` itself.

---

## 5. Hook reference

Every hook query is a `Plugin::scopeWith*For()` method and only matches
plugins with `status = 'installed'`. Each hook renders a Blade partial from
`resources/views/plugins/{slug}/...` in the plugin package, published by
`vendor:publish`.

### 5.1 `has_menu`: sidebar entry

- View: `plugins.{slug}.{portal}.menu`, i.e.
  `resources/views/plugins/{slug}/{portal}/menu.blade.php`
- Rendered in each portal's sidebar (`resources/views/layouts/{portal}/_menu.blade.php`):
  ```blade
  @foreach(\App\Models\Plugin::cachedHook('withMenuFor', '{portal}') as $plugin)
      @includeIf($plugin->menuViewName('{portal}'))
  @endforeach
  ```
- Namespaced by portal, so a plugin targeting several portals can show
  different links in each.

### 5.2 `has_dashboard_widget`: dashboard card

- View: `plugins.{slug}.{portal}.dashboard-widget`
- Rendered at the end of the admin, teacher and student dashboards
  (`{admin,teacher,student}/dashboard/dashboard.blade.php`).

### 5.3 `has_tools_menu`: admin "Tools" menu entry

- View: `plugins.{slug}.tools-menu` (not namespaced by portal; the Tools
  menu exists only in the Admin portal)
- Rendered inside the Tools menu in `layouts/admin/_menu.blade.php`.

### 5.4 `has_profile_tab`: the "Additional Info" panel

The one hook for entity detail pages. Instead of a portal, it is keyed by
`profile_tab_scope`, and it receives the record's `$entityId`.

- View: `plugins.{slug}.profile-tab`, i.e.
  `resources/views/plugins/{slug}/profile-tab.blade.php`, included with
  `['entityId' => $entityId]`.
- `profile_tab_scope` values: `teacher`, `staff`, `student`, `class`,
  `event`, or `both`. **`both` means teacher and staff only**; there is no
  single value for every scope.
- Rendered by `App\Livewire\Admin\ProfileExtraTabs`. All matching plugins
  share one "Additional Info" panel, one row each (first row expanded,
  sorted by plugin name), so a page gets at most one extra tab however many
  plugins use it.
- Available on these pages, next to each page's own tabs:

  | Page | File | `scope` |
  |---|---|---|
  | Teacher detail | `admin/teacher/show.blade.php` | `teacher` |
  | Staff detail | `admin/staff/show.blade.php` | `staff` |
  | Student detail | `admin/member/show.blade.php` | `student` |
  | Class detail | `admin/school/standardlinks/show_form.blade.php` | `class` |
  | Event detail | `admin/events/show.blade.php` | `event` |

  Each page embeds it with one line:
  ```blade
  @livewire('admin.profile-extra-tabs', ['entityId' => $record->id, 'scope' => '{scope}'])
  ```

- To add the panel to another detail page: pick a new scope string (no
  migration needed; the column is a plain string), add it to the validation
  list in `StagePluginInstall` and its form, and to the choices in
  `NewPlugin.php`, then add the `@livewire(...)` line to the page.

### 5.5 `has_before_content` / `has_after_content`: page content

- Views: `plugins.{slug}.{portal}.before-content` and
  `plugins.{slug}.{portal}.after-content`
- For logged-in portals, rendered around `@yield('content')` in the shared
  portal layout, `layouts/_common/layout.blade.php` (and in the admin
  settings layout):
  ```blade
  @foreach(\App\Models\Plugin::cachedHook('withBeforeContentFor', $portalKey) as $plugin)
      @includeIf($plugin->beforeContentViewName($portalKey))
  @endforeach

  @yield('content')

  @foreach(\App\Models\Plugin::cachedHook('withAfterContentFor', $portalKey) as $plugin)
      @includeIf($plugin->afterContentViewName($portalKey))
  @endforeach
  ```
- **These views run on every page of the portal.** The manifest has no
  "which pages" setting; a plugin limits itself inside its own view:
  ```blade
  @if(request()->is('admin/teacher/show/*'))
      {{-- your content --}}
  @endif
  ```
  Put the condition first, before any queries or other work, because the
  view runs on every page load whether or not the condition matches. Match
  on the URL path with `request()->is()` rather than on route names: most
  routes in this app are unnamed.
- **Guest pages: the `web` portal.** No logged-in portal uses the `web`
  key, so `has_after_content` with `"portal": ["web"]` targets guest pages.
  Currently only the login page (`auth/login.blade.php`) renders it,
  directly below the login card, via `plugins.{slug}.web.after-content`.
  There is no `web` before-content slot. If the `plugins` table doesn't
  exist yet (a fresh install), nothing is rendered and login keeps working.
  Use this for deployment-specific additions such as a banner or help
  links, so they stay out of core.

---

## 6. Building a new plugin

1. **Scaffold it** with `php artisan gegok12:newPlugin`. It asks, in order,
   for the slug, display name, vendor (default `gegok12`), version,
   description, author name and email, license (default `MIT`), thumbnail
   and cover image paths, and target portals; then whether to enable each
   hook (`has_menu`, `has_dashboard_widget`, `has_tools_menu` if Admin is
   targeted, `has_profile_tab` with its label and scope,
   `has_before_content`, `has_after_content`); then which user to record as
   the installer.
2. The command writes the package to `custompackages/{vendor}/{slug}/`,
   including a working stub view for every hook you enabled, and installs it
   immediately as a path install. Composer, publishing, route wiring, the npm
   build and migrations run in your terminal, so you see the log right away.
3. **Edit the plugin** in `custompackages/{vendor}/{slug}`. PHP and Blade
   changes take effect immediately; changes to
   `resources/assets/js/g{slug}.js` need `npm run dev` (or `prod`).
4. To pick up changes to published files or routes, re-run the relevant step
   directly, for example
   `php artisan vendor:publish --provider={provider_class} --force`, rather
   than installing again through Plugin Management.

---

## 7. Distributing a plugin

`php artisan gegok12:extractPlugin {slug}` copies
`custompackages/{vendor}/{slug}` into a standalone folder (default
`storage/app/extracted-plugins/{slug}`, override with `--to`), initialises a
git repository, commits, and tags `v{version}` from the manifest. **It never
pushes on its own**; pass both `--remote` and `--push` to do that. Your
local `custompackages/` copy and the host app's Composer wiring are left
untouched, so local development keeps working.

Push the repository wherever you host your code, then install it on any
GegoK12 site by entering its git URL on the stage page. There is no plugin
marketplace or registry; share the repository URL directly.

---

## 8. Quick reference

| Concern | File |
|---|---|
| Database model, hook scopes and view-name helpers | `app/Models/Plugin.php` |
| Install and uninstall | `app/Services/PluginInstaller.php` |
| Shell commands (interface, real, fake) | `app/Services/Process/{ProcessRunner,SymfonyProcessRunner}.php`, `tests/Support/FakeProcessRunner.php` |
| Plugin Management list page | `app/Livewire/SiteAdmin/PluginConsole.php` + `resources/views/livewire/site-admin/plugin-console.blade.php` |
| Stage-an-install page | `app/Livewire/SiteAdmin/StagePluginInstall.php` |
| Scheduled install and uninstall | `app/Console/Commands/ProcessPluginInstalls.php` (`gego:processplugininstalls`) |
| Local scaffolder | `app/Console/Commands/Gegok12/NewPlugin.php` (`gegok12:newPlugin`) |
| Extract to a standalone repository | `app/Console/Commands/Gegok12/ExtractPlugin.php` (`gegok12:extractPlugin`) |
| "Additional Info" panel | `app/Livewire/Admin/ProfileExtraTabs.php` + `resources/views/livewire/admin/profile-extra-tabs.blade.php` |
| Sidebar and Tools menu hooks | `resources/views/layouts/{portal}/_menu.blade.php` |
| Dashboard widget hook | `resources/views/{admin,teacher,student}/dashboard/dashboard.blade.php` |
| Page content hooks | `resources/views/layouts/_common/layout.blade.php`, `resources/views/layouts/admin/settings-layout.blade.php` |
| Login page hook | `resources/views/auth/login.blade.php` |
| Tests | `tests/Feature/PluginInstallerTest.php`, `PluginConsoleDeleteTest.php`, `PluginConsoleSplitTest.php`, `PluginMultiPortalTest.php`, `PluginContentHooksTest.php`, `PluginContentHooksRenderingTest.php`, `LoginPagePluginHookTest.php`, `ProfileExtraTabsTest.php`, `ClassDetailPageHookTest.php` |

---

## 9. Rules and pitfalls

- **Use string columns, not `enum`, on the `plugins` table.** Widening a
  MySQL `enum` needs an `ALTER TABLE ... MODIFY` that has no effect on
  SQLite, where the test suite runs, so new values can't be tested.
  `status`, `source_type` and `profile_tab_scope` are plain strings; adding
  a new `profile_tab_scope` value needs no migration, only an update to the
  validation list.
- **Keep the `both` guard in `scopeWithProfileTabFor()`.** `both` matches
  only when the requested scope is `teacher` or `staff`. Without that guard,
  `both`-scoped plugins would also appear on student, class and event
  pages.
- **Give every Livewire hook view exactly one root element.** A view that is
  only `@if(...) <div>...</div> @endif` renders no root tag when the
  condition is false, and Livewire throws `RootTagMissingFromViewException`.
  Wrap the content in a permanent outer element.
- **Don't build hooks around route names.** Most routes are unnamed, so
  `Route::currentRouteName()` is unreliable. Use
  `request()->is('path/pattern/*')`.
- **Keep published files inside your plugin's own folders.** Publish views
  under your slug (for example `resources/views/{portal}/{slug}/` or
  `resources/views/plugins/{slug}/`). Two plugins that publish the same path
  overwrite each other when both are installed.
