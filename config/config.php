<?php

return [
    'layout' => [
        // Where the main navigation goes: 'sidebar' or 'header'
        'navigation' => 'sidebar',
        // Show the pages of the active group in a second bar
        'secondary' => false,
        // Show the content in a raised panel on a white background
        'inset' => false,
        // Where the labels of form fields go: 'left' or 'top'. On a phone they are always on top
        'labels' => 'left',
    ],

    'theme' => [
        // Greys: 'zinc', 'slate', 'gray', 'neutral', 'stone', 'mauve', 'olive', 'mist' or 'taupe'
        'base' => 'zinc',
        // Any Tailwind colour, e.g. 'lime'. A menu item, group or header can set its own 'accent',
        // which also applies to everything below it. Null keeps the accent of your own CSS
        'accent' => null,
    ],

    // Vite entry points for the admin. They must contain Tailwind and the Flux styles
    'assets' => ['resources/css/app.css', 'resources/js/app.js'],

    // Only needed for menu icons that start with 'fa-'. Set to null to load no kit
    'fontawesomekit_url' => 'https://kit.fontawesome.com/2d1659a0a3.js',

    'ckeditor' => true,

    // Selects the rich text editor: true for the Flux editor, false for CKEditor or TinyMCE (see 'ckeditor')
    'flux' => false,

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
            'icon' => 'home',
        ],
    ],

    'details_for' => 'Details for',
    'record_of_type' => 'Record of the type',
    'create_new' => 'Create New',
];

// TODO clean out things that don't belong in the configuration file
