@php($tenantName = session('tenant_name', config('app.name', 'blueAdmin')))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['border-l-4 border-red-500' => ! app()->isProduction()])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if(config('blue-admin.favicon'))
        <link rel="icon" href="{{ asset(config('blue-admin.favicon')) }}" type="image/x-icon">
    @endif

    <title>{{ filled($title) ? "{$title} | {$tenantName}" : $tenantName }}</title>

    @if(config('blue-admin.font.include'))
        <link href="{{ config('blue-admin.font.include') }}" rel="stylesheet">
    @endif
    @if(config('blue-admin.fontawesomekit_url'))
        <script src="{{ config('blue-admin.fontawesomekit_url') }}" crossorigin="anonymous"></script>
    @endif

    @if($assets = config('blue-admin.assets'))
        @vite($assets)
    @endif
    @livewireStyles

    <style>
        [x-cloak] { display: none; }
        @if(config('blue-admin.font.family'))
            body { font-family: '{{ config('blue-admin.font.family') }}', sans-serif; }
        @endif
    </style>

    @if(app()->isProduction() && config('blue-admin.fathom_site_id'))
        <script src="https://cdn.usefathom.com/script.js" data-site="{{ config('blue-admin.fathom_site_id') }}" defer></script>
    @endif

    @stack('blueadmin_header')
</head>
<body @class(['antialiased', $inset ? 'bg-zinc-50' : 'bg-white'])>
    <div class="min-h-dvh" data-layout>
        {{-- Flux turns this element into a grid and places its direct children by their order. It is not the body,
             because scripts such as TinyMCE add elements to the body that would become part of the grid. --}}
        @if($hasHeader)
            @include('BlueAdminLayouts::partials.header', ['items' => $mainItems])
            @include('BlueAdminLayouts::partials.sidebar', ['items' => $menu, 'mobileItems' => $menu, 'drawerOnly' => true])
        @else
            @include('BlueAdminLayouts::partials.sidebar', ['items' => $mainItems, 'mobileItems' => $menu, 'drawerOnly' => false])
            @include('BlueAdminLayouts::partials.second-header', ['items' => $secondItems])
        @endif

        <flux:main container :inset="$inset" @class(['lg:mt-0' => $inset && ($hasHeader || $secondItems), 'lg:ms-0' => $inset && ! $hasHeader])>
            @if(session()->has('loginas') && auth()->check())
                <flux:callout variant="warning" icon="exclamation-triangle" class="mb-6" inline>
                    <flux:callout.heading>You are impersonating another user ({{ auth()->user()->name }}). Don't forget to stop when you are ready!</flux:callout.heading>
                    @if(Route::has('stoploginas'))
                        <x-slot name="actions">
                            <flux:button size="sm" :href="route('stoploginas')">Back to Admin</flux:button>
                        </x-slot>
                    @endif
                </flux:callout>
            @endif

            <div class="flex items-start">
                @if($hasHeader && $secondItems)
                    @include('BlueAdminLayouts::partials.second-sidebar', ['items' => $secondItems])
                @endif

                <div class="min-w-0 flex-1">
                    <x-ba-admin-breadcrumbs />

                    @if(($showTitle && filled($title)) || isset($actions))
                        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                            @if($showTitle && filled($title))
                                <div>
                                    <flux:heading size="xl" level="1">{{ $title }}</flux:heading>
                                    @if(filled($subtitle))
                                        <flux:subheading size="lg">{{ $subtitle }}</flux:subheading>
                                    @endif
                                </div>
                            @endif

                            @isset($actions)
                                <div class="ms-auto flex flex-wrap items-center gap-2">{{ $actions }}</div>
                            @endisset
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </div>
        </flux:main>
    </div>

    <flux:toast />

    @livewireScripts
    @fluxScripts
    @stack('blueadmin_scripts')
</body>
</html>
