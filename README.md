# blue-admin, a custom admin backend

[![Latest Version on Packagist](https://img.shields.io/packagist/v/ndeblauw/blue-admin.svg?style=flat-square)](https://packagist.org/packages/ndeblauw/blue-admin)
[![Total Downloads](https://img.shields.io/packagist/dt/ndeblauw/blue-admin.svg?style=flat-square)](https://packagist.org/packages/ndeblauw/blue-admin)
![GitHub Actions](https://github.com/ndeblauw/blue-admin/actions/workflows/main.yml/badge.svg)

Build an admin for a Laravel app with a few small classes per model. It has a sortable and searchable index, forms with uploads and rich text, and a page to show a record. The interface is built with [Flux Pro](https://fluxui.dev).

Upgrading from 1.x? Follow the [upgrade guide](UPGRADE.md).

## Requirements

- PHP 8.4, Laravel 12 or 13, Livewire 3.8 or 4
- Tailwind 4 and Vite
- A [Flux Pro](https://fluxui.dev/pricing) licence

Without a Flux Pro licence, use version 1: `composer require ndeblauw/blue-admin:^1.2`.

## Installation

Add the Composer repository of Flux and your credentials, then install the package:

```bash
composer config repositories.flux-pro composer https://composer.fluxui.dev
composer config http-basic.composer.fluxui.dev "your-email" "your-licence-key"
composer require ndeblauw/blue-admin
php artisan vendor:publish --provider="Ndeblauw\BlueAdmin\BlueAdminServiceProvider" --tag=config
```

The credentials are in `auth.json`. Add that file to `.gitignore`.

Create `resources/css/admin.css`:

```css
@import "tailwindcss";
@import "../../vendor/livewire/flux/dist/flux.css";

/* Without this line Tailwind follows the dark mode of the visitor's computer. */
@custom-variant dark (&:where(.dark, .dark *));

@source "../../vendor/ndeblauw/blue-admin/resources/**/*.blade.php";
@source "../views/admin/**/*.blade.php";
```

Add it to `input` in `vite.config.js` and to `assets` in `config/blue-admin.php`, and run `npm run build`:

```php
'assets' => ['resources/css/admin.css', 'resources/js/app.js'],
```

Your app needs its own login, with the named routes `login` and `logout`.

For upload fields, and for rich text with images, also create the `media` table:

```bash
php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations"
php artisan migrate
php artisan storage:link
```

## Your first resource

This example manages the model `App\Models\Post`, with the columns `title` and `body`.

**1. Route.** Replace `auth` with your own admin check if not every user is an admin.

```php
Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    Route::view('/', 'admin.dashboard')->name('dashboard');
    Route::resource('posts', PostController::class);
});
```

The dashboard is a view of your own: put your content in `<x-ba-admin-layout title="Dashboard">`.

**2. Controller**, in `app/Http/Controllers/Admin/PostController.php`:

```php
use Ndeblauw\BlueAdmin\Http\Controllers\AdminController;

class PostController extends AdminController {}
```

**3. Config class**, in `app/BlueAdmin/Post.php`:

```php
use Ndeblauw\BlueAdmin\Models\BlueAdminModel;

class Post extends BlueAdminModel
{
    public $CLASS = \App\Models\Post::class;

    public $name_to_use = 'Posts';

    public $singular_name = 'post';

    public $indexTableColumns = ['title', 'created_at'];
}
```

**4. Form request**, in `app/Http/Requests/PostRequest.php`. Only fields with a rule are saved, and they must be fillable on the model.

```php
public function authorize(): bool
{
    return true;
}

public function rules(): array
{
    return [
        'title' => ['required', 'string', 'max:255'],
        'body' => ['nullable', 'string'],
    ];
}
```

**5. Form**, in `resources/views/admin/posts/_form.blade.php`:

```blade
<x-ba-text name="title" required />
<x-ba-textarea name="body" rte />
```

Add the page to `menu` in `config/blue-admin.php`:

```php
['title' => 'Posts', 'link' => 'admin/posts', 'icon' => 'document-text'],
```

The [skill for AI assistants](resources/boost/skills/blue-admin-backend/SKILL.md) also works as a reference: it lists all fields, their attributes and the properties of the config class. [Laravel Boost](https://github.com/laravel/boost) installs it for you.

## Livewire and your admin check

The index table is a Livewire component, and Livewire sends its updates to its own route. Tell Livewire about your own admin middleware, or it is not checked there:

```php
Livewire::addPersistentMiddleware([EnsureUserIsAdmin::class]);
```

## Layout and colours

```php
'layout' => [
    'navigation' => 'sidebar', // or 'header'
    'secondary' => false,      // the pages of the active group in a second bar
    'inset' => false,          // the content in a raised panel
    'labels' => 'left',        // or 'top'
],

'theme' => [
    'base' => 'zinc',
    'accent' => 'blue',
],
```

A menu item, group or header can have its own `accent`. It applies to its pages and everything below it.

## Uploads

Name the media collections in the config class, and add a field with the same name to the form:

```php
public $filepond = ['photo', 'attachments'];
```

```blade
<x-ba-mediafile name="photo" :accepted-file-types="['image/*']" />
<x-ba-mediafile name="attachments" multiple :max-files="5" :accepted-file-types="['.pdf']" />
```

```php
'photo' => ['nullable', 'string'],
'attachments' => ['nullable', 'array', 'max:5'],
'attachments.*' => ['string'],
```

Do not forget these rules: without a rule for a field, saving the form deletes the files that are stored in it.

The model needs `implements HasMedia` and the trait `InteractsWithMedia`. The accepted types are only checked in the browser: use `acceptsMimeTypes()` on the media collection to enforce them.

Uploaded files wait on the disk and in the folder of `filepond_temporary_files_disk` and `filepond_temporary_files_path` until the form is saved. Use a local disk that is not public. Remove uploads that were never saved in `routes/console.php`:

```php
Schedule::command('blue-admin:prune-uploads')->daily();
```

## Rich text

`<x-ba-textarea rte>` stores HTML. Add the trait `HasRichText` to the model to store markdown, with images in the media library:

```php
class Post extends Model implements HasMedia
{
    use HasRichText;

    protected array $richText = ['body'];
}
```

Show it with `{{ $post->richText('body') }}`, which is safe HTML. For existing HTML, run `blue-admin:check-rich-text` to see what markdown cannot store, and `blue-admin:import-rich-text` to convert it.

## Impersonating users

Blue-admin provides protected login-as routes when an admin authorization middleware is available:

- `GET /users/{user}/login-as`
- `GET /stop-login-as`

By default, the package looks for `isAdmin`, `is_admin`, or `can_login_as` middleware aliases and fails closed if none are available. The middleware must verify the signed-in user may impersonate. You can override it in the published config:

```php
'login_as_route_middleware' => ['web', 'auth', 'can_login_as'],
```

The middleware value may also be a single string. If neither this setting nor a known middleware alias is present, the login-as routes are not registered.

The stop route only needs a login. The user being impersonated usually does not pass the login-as middleware, and stopping only acts on the session key that login-as set.

Login-as is disabled in production by default:

```php
'login_as_enabled_in_production' => false,
```

Set it to `true` only in environments where explicit, audited administrative impersonation is required.

## Testing

```bash
vendor/bin/phpunit                # package tests
vendor/bin/testbench-dusk dusk:chrome-driver --detect
vendor/bin/phpunit tests/Browser  # browser tests, needs Chrome
```

## Developing the package next to an app

```json
"repositories": [
    {
        "type": "path",
        "url": "../blue-admin",
        "options": { "symlink": true, "versions": { "ndeblauw/blue-admin": "2.0.x-dev" } }
    }
]
```

Require `"ndeblauw/blue-admin": "2.0.x-dev"` in the app. Do not deploy the app with this in `composer.json`.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security

If you discover any security related issues, please email nico@bluepundit.eu instead of using the issue tracker.

## Credits

-   [Nico Deblauwe](https://github.com/ndeblauw)
-   [All Contributors](../../contributors)

## License

The GNU GPL, version 3 or later. Please see [License File](LICENSE.md) for more information.
