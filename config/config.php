<?php

return [
    'fontawesomekit_url' => 'https://kit.fontawesome.com/0bde3bbac3.js',
    
    'vite' => false,
    'livewire_v3' => false,
    'livewire_v4' => true,

    'ckeditor' => true,

    'flux' => false,
    'flux-version' => 'v2',
    'flux-layout' => false,

    'font' => [
        'include' => 'https://fonts.bunny.net/css?family=sofia-sans',
        'family' => 'Sofia Sans',
    ],

    // Middleware for the package routes that serve admin data, e.g. ['web', 'auth', 'is.admin']
    'route_middleware' => ['web', 'auth'],
    // Middleware for the upload routes, added after 'web'. Extend it when a login check needs
    // other middleware first, e.g. ['tenant', 'auth']
    'upload_middleware' => ['auth'],
    // Optional middleware override for starting login-as. Defaults to first available
    // alias among isAdmin, is_admin, and can_login_as.
    'login_as_route_middleware' => null,
    // Login-as is disabled in production unless explicitly enabled.
    'login_as_enabled_in_production' => false,

    'filepond_temporary_files_disk' => 'local',
    'filepond_temporary_files_path' => 'filepond',

    'menu' => [
        [
            'title' => 'Dashboard',
            'link' => 'admin/',
            'icon' => 'fa-home',
        ],
    ],

    'details_for' => 'Details for',
    'record_of_type' => 'Record of the type',
    'create_new' => 'Create New',
];

// TODO clean out things that don't belong in the configuration file
