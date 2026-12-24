@php
    $tenantName = session('tenant_name', config('app.name', 'blueAdmin'));

    // Flux draws its greys with zinc, so another base replaces the shades of zinc. Tailwind only finds complete class names.
    $baseClasses = match ($base) {
        'slate' => '[--color-zinc-50:var(--color-slate-50)] [--color-zinc-100:var(--color-slate-100)] [--color-zinc-200:var(--color-slate-200)] [--color-zinc-300:var(--color-slate-300)] [--color-zinc-400:var(--color-slate-400)] [--color-zinc-500:var(--color-slate-500)] [--color-zinc-600:var(--color-slate-600)] [--color-zinc-700:var(--color-slate-700)] [--color-zinc-800:var(--color-slate-800)] [--color-zinc-900:var(--color-slate-900)] [--color-zinc-950:var(--color-slate-950)]',
        'gray' => '[--color-zinc-50:var(--color-gray-50)] [--color-zinc-100:var(--color-gray-100)] [--color-zinc-200:var(--color-gray-200)] [--color-zinc-300:var(--color-gray-300)] [--color-zinc-400:var(--color-gray-400)] [--color-zinc-500:var(--color-gray-500)] [--color-zinc-600:var(--color-gray-600)] [--color-zinc-700:var(--color-gray-700)] [--color-zinc-800:var(--color-gray-800)] [--color-zinc-900:var(--color-gray-900)] [--color-zinc-950:var(--color-gray-950)]',
        'neutral' => '[--color-zinc-50:var(--color-neutral-50)] [--color-zinc-100:var(--color-neutral-100)] [--color-zinc-200:var(--color-neutral-200)] [--color-zinc-300:var(--color-neutral-300)] [--color-zinc-400:var(--color-neutral-400)] [--color-zinc-500:var(--color-neutral-500)] [--color-zinc-600:var(--color-neutral-600)] [--color-zinc-700:var(--color-neutral-700)] [--color-zinc-800:var(--color-neutral-800)] [--color-zinc-900:var(--color-neutral-900)] [--color-zinc-950:var(--color-neutral-950)]',
        'stone' => '[--color-zinc-50:var(--color-stone-50)] [--color-zinc-100:var(--color-stone-100)] [--color-zinc-200:var(--color-stone-200)] [--color-zinc-300:var(--color-stone-300)] [--color-zinc-400:var(--color-stone-400)] [--color-zinc-500:var(--color-stone-500)] [--color-zinc-600:var(--color-stone-600)] [--color-zinc-700:var(--color-stone-700)] [--color-zinc-800:var(--color-stone-800)] [--color-zinc-900:var(--color-stone-900)] [--color-zinc-950:var(--color-stone-950)]',
        'mauve' => '[--color-zinc-50:var(--color-mauve-50)] [--color-zinc-100:var(--color-mauve-100)] [--color-zinc-200:var(--color-mauve-200)] [--color-zinc-300:var(--color-mauve-300)] [--color-zinc-400:var(--color-mauve-400)] [--color-zinc-500:var(--color-mauve-500)] [--color-zinc-600:var(--color-mauve-600)] [--color-zinc-700:var(--color-mauve-700)] [--color-zinc-800:var(--color-mauve-800)] [--color-zinc-900:var(--color-mauve-900)] [--color-zinc-950:var(--color-mauve-950)]',
        'olive' => '[--color-zinc-50:var(--color-olive-50)] [--color-zinc-100:var(--color-olive-100)] [--color-zinc-200:var(--color-olive-200)] [--color-zinc-300:var(--color-olive-300)] [--color-zinc-400:var(--color-olive-400)] [--color-zinc-500:var(--color-olive-500)] [--color-zinc-600:var(--color-olive-600)] [--color-zinc-700:var(--color-olive-700)] [--color-zinc-800:var(--color-olive-800)] [--color-zinc-900:var(--color-olive-900)] [--color-zinc-950:var(--color-olive-950)]',
        'mist' => '[--color-zinc-50:var(--color-mist-50)] [--color-zinc-100:var(--color-mist-100)] [--color-zinc-200:var(--color-mist-200)] [--color-zinc-300:var(--color-mist-300)] [--color-zinc-400:var(--color-mist-400)] [--color-zinc-500:var(--color-mist-500)] [--color-zinc-600:var(--color-mist-600)] [--color-zinc-700:var(--color-mist-700)] [--color-zinc-800:var(--color-mist-800)] [--color-zinc-900:var(--color-mist-900)] [--color-zinc-950:var(--color-mist-950)]',
        'taupe' => '[--color-zinc-50:var(--color-taupe-50)] [--color-zinc-100:var(--color-taupe-100)] [--color-zinc-200:var(--color-taupe-200)] [--color-zinc-300:var(--color-taupe-300)] [--color-zinc-400:var(--color-taupe-400)] [--color-zinc-500:var(--color-taupe-500)] [--color-zinc-600:var(--color-taupe-600)] [--color-zinc-700:var(--color-taupe-700)] [--color-zinc-800:var(--color-taupe-800)] [--color-zinc-900:var(--color-taupe-900)] [--color-zinc-950:var(--color-taupe-950)]',
        default => '',
    };
@endphp
{{-- The scrollbar-gutter keeps the width the same with and without a scrollbar. With an inset layout, a wide screen scrolls the main panel instead of the page. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class([$baseClasses, $inset ? 'max-lg:[scrollbar-gutter:stable]' : '[scrollbar-gutter:stable]', 'border-l-4 border-red-500' => ! app()->isProduction()])>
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
<body @class(['antialiased', $inset ? 'bg-white' : 'bg-zinc-50'])>
    <flux:accent :color="$accent" class="min-h-dvh" data-layout>
        {{-- Flux turns this element into a grid and places its direct children by their order. It is not the body,
             because scripts such as TinyMCE add elements to the body that would become part of the grid. --}}
        @if($hasHeader)
            @include('BlueAdminLayouts::partials.header', ['items' => $mainItems])
            @include('BlueAdminLayouts::partials.sidebar', ['items' => $menu, 'mobileItems' => $menu, 'drawerOnly' => true])
        @else
            @include('BlueAdminLayouts::partials.sidebar', ['items' => $mainItems, 'mobileItems' => $menu, 'drawerOnly' => false])
            @include('BlueAdminLayouts::partials.second-header', ['items' => $secondItems])
        @endif

        <flux:main container :inset="$inset" @class(['bg-zinc-50 lg:[scrollbar-gutter:stable]' => $inset, 'lg:mt-0' => $inset && ($hasHeader || $secondItems), 'lg:ms-0' => $inset && ! $hasHeader])>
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
                    @if($showBreadcrumbs)
                        <x-ba-admin-breadcrumbs />
                    @endif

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
    </flux:accent>

    <flux:toast />

    @livewireScripts
    @fluxScripts
    @stack('blueadmin_scripts')
</body>
</html>
