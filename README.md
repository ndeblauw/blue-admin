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

Blue-admin provides protected login-as routes when an admin authorization middleware is available:

- `GET /users/{user}/login-as`
- `GET /stop-login-as`

By default, the package looks for `isAdmin`, `is_admin`, or `can_login_as` middleware aliases and fails closed if none are available. The middleware must verify the signed-in user may impersonate. You can override it in the published config:

```php
'login_as_route_middleware' => ['web', 'auth', 'can_login_as'],
```

The middleware value may also be a single string. If neither this setting nor a known middleware alias is present, the login-as routes are not registered. The `route_middleware` of the data routes is never used for login-as: being allowed to read admin data does not mean being allowed to impersonate.

The stop route only needs a login. The user being impersonated usually does not pass the login-as middleware, and stopping only acts on the session key that login-as set.

Login-as is disabled in production by default:

```php
'login_as_enabled_in_production' => false,
```

Set it to `true` only in environments where explicit, audited administrative impersonation is required.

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
