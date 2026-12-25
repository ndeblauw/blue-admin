# Upgrade from 1.x to 2.0

Version 2.0 is built with [Flux Pro](https://fluxui.dev). Your config classes, controllers, form requests and `_form.blade.php` views keep working: the `x-ba-*` tags and the values they post are the same, except where this guide says otherwise.

Do the steps in this order, on a branch. The [changelog](CHANGELOG.md) has every change.

## 1. Requirements

- PHP 8.4, Laravel 12 or 13, Livewire 3.8 or 4, Tailwind 4 and Vite.
- A Flux Pro licence.

Not ready for that? Stay on 1.x with `"ndeblauw/blue-admin": "^1.2"`. Also change the constraint if your app requires a branch, such as `dev-main`, `dev-master` or `9999999-dev`: those now give you 2.0.

```bash
grep -n "blue-admin" composer.json
```

Add the Composer repository of Flux and your credentials:

```bash
composer config repositories.flux-pro composer https://composer.fluxui.dev
composer config http-basic.composer.fluxui.dev "your-email" "your-licence-key"
```

The second command writes `auth.json`. Add that file to `.gitignore`. Every place that runs `composer install` needs the credentials: each developer, CI and the server.

```bash
composer require ndeblauw/blue-admin:^2.0 -W
```

## 2. Styles

The admin loads its styles from your Vite build. Create `resources/css/admin.css`:

```css
@import "tailwindcss";
@import "../../vendor/livewire/flux/dist/flux.css";

/* Without this line Tailwind follows the dark mode of the visitor's computer. */
@custom-variant dark (&:where(.dark, .dark *));

@source "../../vendor/ndeblauw/blue-admin/resources/**/*.blade.php";
@source "../views/admin/**/*.blade.php";
```

Add it to `input` in `vite.config.js`, and to the config in the next step. Then run `npm run build`.

Do you use `x-ba-*` fields on pages outside the admin? Those pages need the same `@import` and `@source` lines in their own stylesheet, `@livewireStyles` in the head, and `@livewireScripts` and `@fluxScripts` at the end of the body.

```bash
grep -rln "x-ba-" resources/views | grep -v "views/admin"
```

## 3. Config

Compare your `config/blue-admin.php` with the [new file](config/config.php).

| Old | New |
|---|---|
| `vite` | `assets`, for example `['resources/css/admin.css', 'resources/js/app.js']` |
| `fluxmenu` | `menu` |
| `flux-layout` | `layout.navigation`, `layout.secondary` and `layout.inset` |
| `color` on a menu item | `accent` on a menu item, group or header |
| `livewire_v3`, `livewire_v4`, `flux`, `flux-version`, `ckeditor`, `route_middleware`, `details_for`, `record_of_type`, `create_new` | Not used, remove them |

- Set the colours with `theme.base` and `theme.accent`.
- Set `layout.labels` to `top` to place labels above the fields, as in 1.x.
- Menu icons are [Heroicon](https://heroicons.com) names, such as `home`. Names that start with `fa-` keep working with the Font Awesome kit in `fontawesomekit_url`. Set it to your own kit, or to `null` when you have no `fa-` icons left.

## 4. Custom views

```bash
grep -rnE "BlueAdminGeneric::(old|flux)|BlueAdminLayout::dataTables|index_livewire|index_api|ba-admin-(sidebar|topbar)|ba-fluxadmin|ba-tinymceimage" resources app
grep -rnE "use_livewire_index|use_ajax_index|toggle-|blueadmin\.api" app resources routes
grep -rln '\$models' resources/views/admin
```

- **Index:** every resource uses the Livewire table. A custom `index` view no longer receives `$models`. Render the table instead:

  ```blade
  <x-ba-admin-layout :title="$config->name_to_use" :show-breadcrumbs="false">
      <livewire:ba-index-table :config-class="get_class($config)" />
  </x-ba-admin-layout>
  ```

  Rename `index_livewire` views to `index`. Remove `$use_livewire_index` and `$use_ajax_index` from the config classes.
- **Columns:** an accessor cannot be sorted or searched any more. Set `sortable` or `searchable` on the column for a value that SQL knows, such as a `withCount()` column.
- **Show:** the generic page leaves out attributes in `$hidden` of the model. Name them in `$attributesToShow` to show them.
- **Forms:** add `<input type="hidden" name="_blueadmin_form" value="1">` to a form with your own `<form>` tag. Without it, tags, checkboxes and files that were removed come back after a validation error.
- **Required fields:** date pickers, searchable selects and tag fields no longer block an empty value in the browser. Check that the form request has a `required` rule.
- **Config classes:** rename your own members if they collide with the new methods `getLivewireIndexColumns()`, `getDefaultSortColumn()`, `getDefaultSortDirection()`, `indexQuery()`, `applyIndexSearch()`, `applyIndexSort()`, `pluralName()` and `singularName()`, or the properties `$defaultSortColumn`, `$defaultSortDirection` and `$singular_name`.
- **Policies:** with `use_model_policies`, policies that Laravel finds through the Gate now count too, and can give a 403.

## 5. Uploads

`<x-ba-mediafile>` keeps its name, attributes and posted values: a string for one file, an array with `multiple`.

- An empty field posts nothing. In 1.x it posted an empty value, so a `present` rule now fails.
- The config keys `filepond_temporary_files_disk` and `filepond_temporary_files_path` had no effect in 1.x. They do now. Check that the disk is a local disk that is not public, and that the folder only holds uploads.
- A media collection with a limit, such as `onlyKeepLatest(3)`, no longer deletes the oldest files when a form adds more. The form shows an error. Set the same number as `:max-files` on the field.
- `accepted-file-types` now works. It takes MIME types and extensions. This check is only in the browser: use `acceptsMimeTypes()` on the media collection to enforce it.
- Uploading needs a login. Set `upload_middleware` when your app uses upload fields on pages for guests, or needs other middleware first.
- Remove your own Filepond scripts and styles if nothing else uses them.

Uploads of forms that were never saved stay on the disk. Remove them every day in `routes/console.php`:

```php
Schedule::command('blue-admin:prune-uploads')->daily();
```

The command removes files older than 24 hours, in subfolders with a name that an upload gets: 16 letters and digits, or a UUID. Use a folder that only holds uploads, and look at what is in there before you run it for the first time.

## 6. Rich text

`<x-ba-textarea rte>` always uses the Flux editor and still stores HTML. Text that nobody edits stays the same. An edit drops `div`, `object` and `embed` elements, classes and inline styles.

You can store markdown instead, with images in the media library. Check first what would be lost:

```bash
php artisan blue-admin:check-rich-text "App\Models\Post" body
```

Then add the trait `HasRichText` to the model and import the text into a new column with `blue-admin:import-rich-text`. Keep the old column until you have checked the result.

`<x-ba-tinymceimage>` is gone. Use a rich text field with `HasRichText`.

## 7. Access

The index table is a Livewire component. Livewire sends its updates to its own route, so middleware of your admin routes does not run for them, unless Livewire knows it. Add your admin check in the `boot()` method of a service provider:

```php
Livewire::addPersistentMiddleware([EnsureUserIsAdmin::class]);
```

In a multi-tenant app, the tenant must be known on two more places:

```php
// In a service provider
Livewire::setUpdateRoute(fn ($handle) => Route::post('/livewire/update', $handle)->middleware(['web', 'tenant']));

// In config/blue-admin.php
'upload_middleware' => ['tenant', 'auth'],
```

## 8. Check these pages

- [ ] The dashboard, and the menu on a phone.
- [ ] The index of each resource: sort, search and go to the next page.
- [ ] Create, edit and show a record of each resource. Save once without changes and check that nothing changed.
- [ ] A form with a validation error.
- [ ] Upload, reorder and remove a file, for a field with one file and a field with several.
- [ ] A rich text field with an image or table in it.
- [ ] Delete a record.
- [ ] Log in as another user and stop, if you use that.
- [ ] The admin as a user who is not an admin.
- [ ] Pages outside the admin that use `x-ba-*` fields.
