<?php

use Illuminate\Support\Facades\Route;

Route::middleware('web')->group( function() {
    // Uploads need a login, but not admin rights: apps also use the upload fields on other pages.
    Route::middleware(config('blue-admin.upload_middleware', ['auth']))->group(function () {
        // Filepond routes
        Route::prefix('blueadmin/filepond')->group(function () {
            Route::post('/', [Ndeblauw\BlueAdmin\Http\Controllers\FilepondController::class, 'upload'])->name('filepond.upload');
            Route::delete('/', [Ndeblauw\BlueAdmin\Http\Controllers\FilepondController::class, 'delete'])->name('filepond.delete');
        });

        // Images in the rich text editor
        Route::post('blueadmin/rich-text-images', [Ndeblauw\BlueAdmin\Http\Controllers\RichTextImageController::class, 'store'])->name('rich-text-images.store');
        Route::get('blueadmin/rich-text-images/{uuid}', [Ndeblauw\BlueAdmin\Http\Controllers\RichTextImageController::class, 'show'])->name('rich-text-images.show');
    });

    // Login-as needs a middleware that checks the signed-in user may impersonate. The
    // middleware of the data routes is not used as a fallback: being allowed to read
    // admin data does not mean being allowed to log in as someone else.
    $loginAsMiddleware = config('blue-admin.login_as_route_middleware');
    if (is_string($loginAsMiddleware)) {
        $loginAsMiddleware = [$loginAsMiddleware];
    } elseif (!is_array($loginAsMiddleware)) {
        $loginAsMiddleware = null;
        foreach (['isAdmin', 'is_admin', 'can_login_as'] as $candidate) {
            if (array_key_exists($candidate, app('router')->getMiddleware())) {
                $loginAsMiddleware = [$candidate];
                break;
            }
        }
    }

    $loginAsEnabled = !app()->isProduction() || config('blue-admin.login_as_enabled_in_production', false);
    if ($loginAsEnabled && $loginAsMiddleware) {

        Route::middleware(array_merge(['auth'], $loginAsMiddleware))->group(function () {
            Route::get('users/{user}/login-as', [Ndeblauw\BlueAdmin\Http\Controllers\UserLoginAsController::class, 'loginAs'])->name('loginas');
        });
        Route::get('stop-login-as', [Ndeblauw\BlueAdmin\Http\Controllers\UserLoginAsController::class, 'stopLoginAs'])->middleware('auth')->name('stoploginas');
    }

    if (class_exists(\App\Http\Controllers\Auth\AuthenticatedSessionController::class)) {
        Route::get('admin/logout', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('admin.logout');
    }
});
