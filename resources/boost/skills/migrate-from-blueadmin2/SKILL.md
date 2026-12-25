---
name: migrate-from-blueadmin2
description: Migrate an existing Laravel app from the legacy ndeblauw/blueadmin2 package to ndeblauw/blue-admin.
metadata:
  author: Nico Deblauwe
---

# Migrate from blueadmin2 to blue-admin

## Overview

Use this skill when a project still depends on the legacy `ndeblauw/blueadmin2`
package and has to move to `ndeblauw/blue-admin`. This is **not a drop-in
upgrade**: both packages share the `Ndeblauw\BlueAdmin\` namespace but the new
package changes routing, configuration, validation, layouts and UI.

The migration is a refactor of the admin layer, not a composer-only update.
Treat it as a small project with a clear before/during/after checklist.

### Architectural differences

| Concern | Legacy `blueadmin2` | New `blue-admin` |
|---|---|---|
| Routing | One catch-all `BlueAdmin::routes()` | One `Route::resource()` per resource |
| Config class | `App\BlueAdmin\X`, `$model`, `$fields` | `App\BlueAdmin\X`, `$CLASS`, `$name_to_use`, `$indexTableColumns` |
| Validation | `validation()` on the config class | `App\Http\Requests\XRequest` |
| Base class | `Ndeblauw\BlueAdmin\BlueAdminModel` | `Ndeblauw\BlueAdmin\Models\BlueAdminModel` |
| Layout | `@extends('BlueAdminLayouts::app')` | `<x-ba-admin-layout>` |
| UI | Bootstrap | Flux Pro and Tailwind 4 |
| Media | `x-ba-filepondupload` (field name) | `x-ba-mediafile` (field name = media collection) |
| Route names | `blueadmin.*` | `admin.*` |
| Config file | `config/blueadmin.php` | `config/blue-admin.php` |
| Dashboard | vendor dashboard route | none; create your own |

> The new package is GPL-licensed while the legacy package was proprietary.
> Confirm license compliance before distributing a project that contains it.

This skill targets blue-admin 2.0. It needs PHP 8.4, Laravel 12 or 13, Livewire
3.8 or 4, Tailwind 4 and a Flux Pro licence. Read the installation part of the
`README.md` in `vendor/ndeblauw/blue-admin` too. Without a Flux Pro licence,
install `^1.2` and use the version of this skill in that release.

## Before you start

### 1. Protect yourself

- Create a dedicated branch, e.g. `opencode/blue-admin-switch`.
- Back up the database (or at least the `media` table) before touching code.
- Confirm the test suite runs against an **isolated** test database. A
  `RefreshDatabase` test against a populated `DB_DATABASE` wipes it. Check
  `phpunit.xml`, `.env.testing`, or run tests with a temporary SQLite file /
  `:memory:` connection.

### 2. Inventory the legacy admin

Collect the full surface area before editing anything:

```bash
grep -rn "blueadmin2\|BlueAdmin::routes\|BlueAdminModel" app config routes resources
grep -rn "blueadmin\." app routes resources
grep -rn "BlueAdminLayouts\|BlueAdminComponents\|BlueAdminPages" app resources
grep -rln "x-blueadmin-card\|x-ba-filepondupload" resources
ls app/BlueAdmin app/Http/Controllers/Admin resources/views/admin
cat config/blueadmin.php
```

Record:

- every `App\BlueAdmin\*` config class and its `$fields` / `validation()`;
- every `_form.blade.php`, custom `show.blade.php` and `index.blade.php`;
- every custom admin controller (routes that are not handled by the catch-all);
- every route link (`route('blueadmin.*')`) in views, mailables and Livewire;
- media collections and their exact names (`registerMediaCollections()`);
- the admin menu, icons and section headers;
- any public-site code that reuses a class you are about to rename.

### 3. Check the dependency graph

```bash
composer show ndeblauw/blueadmin2
composer show spatie/laravel-medialibrary spatie/laravel-permission
grep -rn "Yajra\|Dyrynda\|yajra\|dyrynda" app config routes resources
```

- The legacy package pulled in `yajra/laravel-datatables-oracle` and
  `dyrynda/laravel-cascade-soft-deletes`. They disappear on removal; verify the
  app does not reference them.
- `blue-admin` requires `spatie/laravel-permission`. It is usually already
  installed transitively. Only publish its config/migrations if you actually
  enable policies or permissions.

### 4. Look for collisions

These cause the most painful silent bugs:

- **Namespaced class collisions.** `ContactController`, `SeriesController`,
  `VideoController`, etc. often already exist in `Site\` and/or `Admin\`.
  Import the admin versions with aliases in `routes/web.php`.
- **FormRequest collisions.** If `app/Http/Requests/{Model}Request.php` already
  exists for the public site (typical for `ContactRequest`), the admin
  `AdminController` will auto-discover and reuse it, inheriting unrelated rules
  (strict `message` length, `email:rfc,dns`, etc.). Rename the public request
  (e.g. `ContactFormRequest`) and update its callers, then create an
  admin-specific `{Model}Request`.
- **Custom controller collisions.** If `App\Http\Controllers\Admin\VideoController`
  already exists, either make that class extend the vendor
  `Ndeblauw\BlueAdmin\Http\Controllers\AdminController` (recommended, keeps the
  custom actions) or rename it and set `const CONFIG = \App\BlueAdmin\Video::class`
  on the new resource controller.
- **Missing relations in custom show views.** Legacy views sometimes call
  relations that are referenced elsewhere but never defined on the model. Fix
  them before rewriting the view, otherwise the page 500s.
- **NOT NULL columns not present in the form.** Example: `contacts.senderip` has
  no default and the admin form never posted it. Add a hidden input, or merge it
  into the FormRequest's `validated()`.

## During the migration

### Step 1 — Swap the package

Both packages define `Ndeblauw\BlueAdmin\BlueAdminServiceProvider` and the same
namespaces. **Never keep both installed at the same time.**

```bash
composer remove ndeblauw/blueadmin2 --no-interaction
composer config repositories.flux-pro composer https://composer.fluxui.dev
composer require ndeblauw/blue-admin:^2.0 -W --no-interaction
```

Composer needs the Flux Pro credentials of the user. Ask the user to add them; do
not ask for the licence key in the chat, and never commit `auth.json`.

Remove the legacy VCS repository entry from `composer.json` (the old package was
served from a private `blueadmin2.git` repository).

> On Laravel 13, `composer` runs `artisan package:discover`, which boots the
> router and loads `routes/web.php`. If that file still calls
> `BlueAdmin::routes()`, the command fails with
> `Class "Ndeblauw\BlueAdmin\BlueAdmin" not found`. Remove the old route call
> before (or in the same change as) the composer swap.

### Step 2 — Publish and configure `blue-admin`

```bash
php artisan vendor:publish \
  --provider="Ndeblauw\BlueAdmin\BlueAdminServiceProvider" \
  --tag=config
```

This creates `config/blue-admin.php`. Delete `config/blueadmin.php`.

Recommended starting points:

```php
// Vite entry points of the admin, see step 8
'assets' => ['resources/css/admin.css', 'resources/js/app.js'],

'theme' => ['base' => 'zinc', 'accent' => 'blue'],

// Only for menu icons that start with 'fa-'
'fontawesomekit_url' => null,

// Optional; the package only registers login-as when it finds an alias named
// isAdmin, is_admin or can_login_as. A lowercase isadmin alias does not match,
// so set it explicitly if you want impersonation.
'login_as_route_middleware' => null,
'login_as_enabled_in_production' => false,
```

The index table is a Livewire component, and its updates do not run the
middleware of the admin routes. Add the admin check of the app in a service
provider: `Livewire::addPersistentMiddleware([EnsureUserIsAdmin::class]);`

Menu format (different from the legacy `type`, leading slash and icon format):

```php
'menu' => [
    ['title' => 'Dashboard', 'link' => 'admin', 'icon' => 'home'],
    ['header' => 'Interactions'],
    ['title' => 'Contacts', 'link' => 'admin/contacts', 'icon' => 'chat-bubble-left-right'],
    ['header' => 'Site content'],
    ['title' => 'Services', 'link' => 'admin/services', 'icon' => 'squares-2x2', 'accent' => 'sky'],
],
```

Nuances:

- Section dividers use `['header' => '...']`, not `'type' => 'header'`.
- `link` must match the route URI exactly, without a leading slash (`admin`,
  not `/admin`), otherwise the active state never matches.
- Icons are Heroicon names. A bare `fa-comments` works with a Font Awesome kit.
- `accent` on an item, group or header colours its pages and everything below it.

### Step 3 — Config classes (`app/BlueAdmin/*.php`)

Rewrite every class against the new base class. Property mapping:

| Legacy | New |
|---|---|
| `use Ndeblauw\BlueAdmin\BlueAdminModel;` | `use Ndeblauw\BlueAdmin\Models\BlueAdminModel;` |
| `public $model = ...;` | `public $CLASS = ...;` |
| `public $fields = [...]` | remove (forms are Blade now) |
| `validation()` | move to `app/Http/Requests/{Model}Request.php` |
| `public $indexColumns = [...]` | `public $indexTableColumns = [...]` |
| `public $index_orderby = ...` | remove |
| `public $icon = ...` | remove (menu config owns icons) |
| `public $name_to_use = ...` | keep; required for headings |
| `public $title_field = ...` | keep (defaults to `title`) |
| `'type' => 'mediafile'` / `'filepond'` | `public $filepond = ['<collection>', ...]` |

Minimal example:

```php
<?php

namespace App\BlueAdmin;

use Ndeblauw\BlueAdmin\Models\BlueAdminModel;

class Video extends BlueAdminModel
{
    public $CLASS = \App\Models\Video::class;

    public $name_to_use = "Video's";

    public $title_field = 'title';

    public $indexTableColumns = ['title', 'slug', 'chapter', 'sort_order'];

    public $filepond = ['video-attachments'];
}
```

Media nuance: the new package writes to the media collection named exactly like
the form field / `$filepond` key. Do **not** assume the legacy field names
(`image`, `attachment`) are the collection names. Check
`registerMediaCollections()` and existing data:

```sql
select collection_name, model_type, count(*) from media group by collection_name, model_type;
```

If the `media` table is empty you can freely pick the names; otherwise keep the
existing collection names so public pages and downloads keep working.

### Step 4 — Controllers

Create one empty controller per resource:

```php
<?php

namespace App\Http\Controllers\Admin;

use Ndeblauw\BlueAdmin\Http\Controllers\AdminController;

class ContactController extends AdminController
{
    //
}
```

- The vendor controller discovers `App\BlueAdmin\{ControllerNameWithoutController}`
  by class name. `ContactController` -> `App\BlueAdmin\Contact`.
- If a controller already exists for custom actions (e.g. `VideoController`),
  make it extend the vendor controller instead of creating a duplicate. Custom
  methods keep working.
- If you must keep a different class name, set
  `const CONFIG = \App\BlueAdmin\Video::class;` on the resource controller.

### Step 5 — FormRequests

The vendor controller looks for `App\Http\Requests\{modelname}Request`
(PascalCase, e.g. `VideoRequest`) on `store()` and `update()`.

```php
public function authorize(): bool
{
    return true; // authorization happens in AdminController::policyCheck()
}

public function rules(): array
{
    return [
        'title' => ['required', 'max:255'],
        'slug' => ['required', 'max:255', Rule::unique('videos', 'slug')->ignore($this->video)],
        'series_id' => ['required', 'numeric'],
        'video-attachments' => ['nullable', 'array'],
        'video-attachments.*' => ['string'],
    ];
}
```

Rules that are easy to forget:

- Every `$config->filepond` key needs a rule, or uploads are dropped and stored
  files are deleted: `'name' => ['nullable', 'string']` for one file, or
  `'name' => ['nullable', 'array']` and `'name.*' => ['string']` with `multiple`.
- Every `$config->belongsToMany` key needs the same array rules, or
  `sync([])` wipes relations on every save.
- `Rule::unique(...)->ignore($this->{routeParam})` must use the route parameter
  name. For `Route::resource('videos', ...)` the update URL is
  `admin/videos/{video}`, so use `$this->video` (singular snake case).
- Do not add relation-only inputs to the rules unless they are declared in
  `$belongsToMany`; otherwise they reach `Model::create()` and fail on an
  unknown column.

### Step 6 — Routes

The new package does not provide a catch-all or a dashboard. Register resources
explicitly inside the existing admin group:

```php
Route::prefix('admin')->middleware(['auth:sanctum', 'isadmin'])->group(function () {
    Route::get('/', fn () => view('admin.dashboard'))->name('admin.dashboard');

    // Custom routes first, with their full names
    Route::get('videos/{video}/update-from-vimeo', [VideoController::class, 'updateFromVimeo'])
        ->name('admin.videos.updateFromVimeo');

    // Generic CRUD
    Route::resource('contacts', ContactController::class)->names('admin.contacts');
    Route::resource('videos', VideoController::class)->names('admin.videos');
    Route::resource('users', UserController::class)->names('admin.users')->only(['index', 'show']);
});
```

Nuances:

- If the admin group already has `->name('admin.')`, do **not** pass
  `->names('admin.contacts')`; that produces `admin.admin.contacts.*`. Choose one
  style: either a name-prefixed group with bare resources, or no prefix with
  `->names()` per resource.
- The new package has **no dashboard route**. Add one and point the menu at it.
- The package registers `admin/logout` only when the app has
  `App\Http\Controllers\Auth\AuthenticatedSessionController`. The menu of the user
  uses the route `logout` of the app.
- Only register `index` and `show` when the model has no `_form.blade.php`.
  Otherwise create/edit links render a "form not found" page and
  store/update fail because the FormRequest does not exist.
- Uploads need a login, but not admin rights. Change `upload_middleware` in the
  config when the login check needs other middleware first.

### Step 7 — Views

Convert layouts and components:

| Legacy | New |
|---|---|
| `@extends('BlueAdminLayouts::app')` + `@section('main')` | `<x-ba-admin-layout>` |
| `x-blueadmin-card` | plain Tailwind card, or `x-ba-*` UI components |
| `x-ba-filepondupload` | `x-ba-mediafile` |
| `@push('blueadmin_header')` / `@push('blueadmin_scripts')` | keep the stack names, but put pushes **inside** the layout slot |
| `$m`, `$modelname` in show views | `$model`, `$config`, `$attributesToShow` |

Form details:

- `size="col-12"` is ignored (labels are left of the fields), so do
  not keep Bootstrap `row`/`col-*` wrappers expecting a layout.
- The new `x-ba-info` is a form element and requires `label` **and** `value`
  (the legacy one accepted `name`).
- `x-ba-belongsto name="series"` appends `_id`; validate and persist
  `series_id`.
- The `x-ba-mediafile` component reads existing files from the collection
  matching `name`, and posts a text for each file. The collection name is
  the field name.
- Use one `_form.blade.php` per resource; the vendor create/edit views include
  it and fall back to a red "form not found" placeholder if it is missing.

Show/index details:

- The generic index only shows Create/Edit links when
  `admin.{modelsname}._form` exists.
- The generic show page uses `$title_field` as title. Set it when the model has no
  `title`.
- The generic show page lists all attributes except those in `$hidden` of the model.
  Set `$attributesToShow` to choose them.

Replace legacy links:

- `route('blueadmin.edit', ['modelname' => ..., 'id' => ...])` ->
  `route('admin.{resource}.edit', $model)`.
- `blueadmin.destroy.get` (a legacy GET delete route) no longer exists; use a
  `POST` form with `@method('DELETE')` to `admin.{resource}.destroy`.

### Step 8 — Tailwind / assets

Create `resources/css/admin.css`, and add it to `input` in `vite.config.js` and to
`assets` in `config/blue-admin.php`:

```css
@import "tailwindcss";
@import "../../vendor/livewire/flux/dist/flux.css";

/* Without this line Tailwind follows the dark mode of the visitor's computer. */
@custom-variant dark (&:where(.dark, .dark *));

@source "../../vendor/ndeblauw/blue-admin/resources/**/*.blade.php";
@source "../views/admin/**/*.blade.php";
```

A separate file keeps the admin apart from the public site, also when that resets
the palette with `--color-*: initial`.

Run the asset build (`npm run build`, or the project's equivalent) before
verifying pages.

## After the migration

### Automated checks

```bash
php artisan route:list --path=admin
php artisan view:cache
vendor/bin/pint --dirty --format agent
php artisan test --compact
```

Test at minimum:

- guests are redirected to login;
- non-admins are rejected by the admin middleware;
- every resource `index` and `create` page returns 200 for an admin;
- one `store` per simple resource, including validation failures;
- custom show pages render (these catch missing relations and variables);
- routes that should not exist (e.g. `users.edit` when read-only) return 404.

Run `RefreshDatabase` tests against a dedicated database (SQLite in-memory or a
separate MySQL schema). Never point them at the populated development database.

### Manual checks

- `/admin` dashboard and sidebar active states.
- Create, edit, show and delete for every resource.
- File uploads: new upload, existing file shown, file removed, file order.
- Rich text editor saves its content.
- Video/series sorter reorder, edit and delete links.
- Logout (`admin/logout`), breadcrumbs, and any custom admin views.
- The public site: contact/intake forms, series pages, downloads, mail links.

### Grep for leftovers

```bash
grep -rn "blueadmin2\|BlueAdmin::routes" app config routes resources tests
grep -rn "blueadmin\.\|BlueAdminLayouts\|BlueAdminComponents\|BlueAdminPages" app resources
grep -rln "x-blueadmin-card\|x-ba-filepondupload" resources
```

Everything should be gone.

## Rollback

Because the migration is a branch-sized refactor, roll back by reverting the
branch (or the merge commit). Reinstalling `blueadmin2` alone is not enough:
restore `routes/web.php`, the old config classes, the old views, and the old
`composer.json` repository entry together.

## Quick checklist

- [ ] Branch created and database backed up.
- [ ] Legacy admin inventoried (config classes, views, routes, controllers, menu).
- [ ] FormRequest / controller name collisions resolved.
- [ ] Test database isolated.
- [ ] `blueadmin2` removed and `blue-admin` installed (never both).
- [ ] Old VCS repository entry removed from `composer.json`.
- [ ] `config/blue-admin.php` published; `config/blueadmin.php` deleted.
- [ ] `assets` and `theme` set in the config.
- [ ] The app's admin middleware added with `Livewire::addPersistentMiddleware()`.
- [ ] `blue-admin:prune-uploads` scheduled daily.
- [ ] Config classes migrated (`$CLASS`, `$name_to_use`, `$indexTableColumns`, `$filepond`).
- [ ] Controllers created/extended; custom controllers preserved.
- [ ] FormRequests created with filepond/belongsToMany/unique rules.
- [ ] Resources registered; dashboard route added; users read-only if no form.
- [ ] The app has a route `logout`.
- [ ] Views migrated to `<x-ba-admin-layout>` and `x-ba-*` components.
- [ ] Media field names match real collection names.
- [ ] Legacy route names, cards and filepond components removed.
- [ ] Tailwind sources/colors updated and assets built.
- [ ] Route list, view cache, Pint and tests pass.
- [ ] Manual CRUD/upload/RTE/sorter/logout/public-site checks pass.
