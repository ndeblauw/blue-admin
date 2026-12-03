# blue-admin, a custom admin backend

[![Latest Version on Packagist](https://img.shields.io/packagist/v/ndeblauw/blue-admin.svg?style=flat-square)](https://packagist.org/packages/ndeblauw/blue-admin)
[![Total Downloads](https://img.shields.io/packagist/dt/ndeblauw/blue-admin.svg?style=flat-square)](https://packagist.org/packages/ndeblauw/blue-admin)
![GitHub Actions](https://github.com/ndeblauw/blue-admin/actions/workflows/main.yml/badge.svg)

Documentation will follow once the pacakge becomes stable...

## Installation

You can install the package via composer:

```bash
composer require ndeblauw/blue-admin
```

Or manually add the following line to composer.json for the legacy version:
```
  "ndeblauw/blue-admin": "^1.0",
```
or for the newest version
```
  "ndeblauw/blue-admin": "9999999-dev",
```

## Installation in local development

Add to your composer.json
```
"repositories": {
    "blueadmin": {
        "type": "path",
        "url": "D:/HERD/blue-admin", // or whatever directory you use
        "options": {
            "symlink": true
        }
    }
},
"require": {
   ...
   "ndeblauw/blue-admin": "@dev", 
   ...
} 
```


## Usage
When using vite, don't forget to add to `tailwind.config.js`the following line
```js
export default {
    content: [
        // Existing paths
        './vendor/ndeblauw/blue-admin/resources/**/*.blade.php', // <-- ADD THIS
    ],
```


When using the Tinymceimage component, don't forget to add `blueadmin/tinymce/upload` to the $except list in the `\App\Http\Middleware\VerifyCsrfToken.php` middleware to make sure the image uploads will happen.

```php
protected $except = [
  'blueadmin/tinymce/upload', // add this line
];
```

The data endpoint behind the index tables (`blueadmin/api/v1/{model}`) uses the `route_middleware` config key, which defaults to `['web', 'auth']`. Add your own admin check after publishing the config:

```php
'route_middleware' => ['web', 'auth', 'is.admin'],
```

### Impersonating users

Blue-admin does not register login-as routes. Applications that need this feature must implement and protect it themselves in their own routes file. For example:

```php
Route::middleware(['web', 'auth', 'is.admin'])
    ->prefix('admin/login-as')
    ->group(function () {
        Route::get('/stop', function () {
            $originalUserId = session()->pull('loginas');
            abort_unless($originalUserId, 404);

            auth()->login(\App\Models\User::findOrFail($originalUserId));

            return redirect()->route('admin.users.index');
        })->name('stoploginas');

        Route::get('/{user}', function (\App\Models\User $user) {
            abort_if(app()->isProduction(), 404);

            Gate::authorize('impersonate', $user);

            session()->put('loginas', auth()->id());
            auth()->login($user);

            return redirect()->route('admin.users.index');
        })->name('loginas');
    });
```

Use a named middleware that verifies the signed-in user is an administrator, and add an authorization rule such as `Gate::define('impersonate', ...)` to restrict which users may be impersonated. Keep impersonation disabled in production unless this is an explicitly supported requirement, and prefer route model binding plus server-side authorization over checking only a user ID.

### Testing

```bash
composer test
```

### Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

### Security

If you discover any security related issues, please email nico@bluepundit.eu instead of using the issue tracker.

## Credits

-   [Nico Deblauwe](https://github.com/ndeblauw)
-   [All Contributors](../../contributors)

## License

The GNU GPLv3. Please see [License File](LICENSE.md) for more information.

## Laravel Package Boilerplate

This package was generated using the [Laravel Package Boilerplate](https://laravelpackageboilerplate.com).
