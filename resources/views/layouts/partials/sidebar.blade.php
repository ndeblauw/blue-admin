@php($showsSameMenuEverywhere = $drawerOnly || $items == $mobileItems)

<flux:sidebar sticky collapsible="mobile" @class(['bg-zinc-50 border-zinc-200', $inset ? 'max-lg:border-e' : 'border-e', 'lg:hidden' => $drawerOnly])>
    <flux:sidebar.header>
        @include('BlueAdminLayouts::partials.brand')
        <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />
    </flux:sidebar.header>

    @unless($showsSameMenuEverywhere)
        <flux:sidebar.nav class="max-lg:hidden">
            @include('BlueAdminLayouts::partials.sidebar-items', ['items' => $items])
        </flux:sidebar.nav>
    @endunless

    <flux:sidebar.nav :class="$showsSameMenuEverywhere ? '' : 'lg:hidden'">
        @include('BlueAdminLayouts::partials.sidebar-items', ['items' => $mobileItems])
    </flux:sidebar.nav>

    @unless($drawerOnly)
        <flux:spacer />
        @include('BlueAdminLayouts::partials.user-menu', ['placement' => 'sidebar'])
    @endunless
</flux:sidebar>
