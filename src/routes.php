<?php

use Illuminate\Support\Facades\Route;
use Ndeblauw\BlueAdmin\BlueAdminController;

Route::middleware('web')->group( function() {
    // Uploads need a login, but not admin rights: apps also use the upload fields on other pages.
    Route::middleware(config('blue-admin.upload_middleware', ['auth']))->group(function () {
        // Filepond routes
        Route::prefix('blueadmin/filepond')->group(function () {
            Route::post('/', [Ndeblauw\BlueAdmin\Http\Controllers\FilepondController::class, 'upload'])->name('filepond.upload');
            Route::delete('/', [Ndeblauw\BlueAdmin\Http\Controllers\FilepondController::class, 'delete'])->name('filepond.delete');
        });

        // Tinymce image upload
        Route::post('blueadmin/tinymce/upload', Ndeblauw\BlueAdmin\Http\Controllers\TinymceImageUploadController::class)->name('tinymce.upload');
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

    Route::get('admin/logout', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('admin.logout');

    // Auxiliary routes for blueadmin functionality
    Route::get('blueadmin/toggle-statesave/{modelname}/', [Ndeblauw\BlueAdmin\Http\Controllers\BlueAdminController::class, 'toggleStateSave'])->name('blueadmin.index.toggle-statesave');
    Route::get('blueadmin/toggle-show-delete/{modelname}/', [Ndeblauw\BlueAdmin\Http\Controllers\BlueAdminController::class, 'toggleShowDelete'])->name('blueadmin.index.toggle-show-delete');
    Route::get('blueadmin/toggle-open-new-window/{modelname}', [Ndeblauw\BlueAdmin\Http\Controllers\BlueAdminController::class, 'toggleOpenNewWindow'])->name('blueadmin.index.toggle-open-new-window');
});

// Routes that serve admin data need a login. Apps can add their own admin check
// through the blue-admin.route_middleware config key.
Route::middleware(config('blue-admin.route_middleware', ['web', 'auth']))->group(function () {
    // Deprecated: the generic index no longer uses this endpoint. It will be removed in 3.0.
    Route::get('blueadmin/api/v1/{modelname}', Ndeblauw\BlueAdmin\Http\Controllers\ApiIndexController::class)->name('blueadmin.api.index');
});
