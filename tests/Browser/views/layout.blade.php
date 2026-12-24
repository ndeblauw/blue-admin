<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Demo</title>
    <style>svg { width: 1rem; height: 1rem; } [as="div"], [aria-label] { min-width: 1rem; min-height: 1rem; }</style>
    @livewireStyles
    @stack('blueadmin_header')
</head>
<body>
    {{ $slot }}
    @livewireScripts
    @unless(request()->boolean('noflux'))
        @fluxScripts
    @endunless
    @stack('blueadmin_scripts')
</body>
</html>
