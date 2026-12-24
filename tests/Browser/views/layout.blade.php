<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Demo</title>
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
