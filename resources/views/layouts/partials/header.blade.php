@use('Ndeblauw\BlueAdmin\View\Components\Adminui\Icon')

<flux:header :container="! $inset" @class(['bg-zinc-50', 'border-b border-zinc-200' => ! $inset])>
    <flux:sidebar.toggle class="me-2 lg:hidden" icon="bars-2" inset="left" />

    @include('BlueAdminLayouts::partials.brand')

    <flux:navbar scrollable class="-mb-px ms-4 min-w-0 max-lg:hidden" data-main-bar>
        @foreach($items as $item)
            @if($item->type === 'group')
                <flux:dropdown>
                    <flux:navbar.item icon:trailing="chevron-down" :current="$item->active" :icon="Icon::for($item->icon)">{{ $item->title }}</flux:navbar.item>

                    <flux:navmenu class="max-h-[80vh] overflow-y-auto">
                        @foreach($item->items as $page)
                            @if($page->type === 'separator')
                                <flux:navmenu.separator />
                            @elseif($page->type === 'header')
                                <flux:menu.heading>{{ $page->title }}</flux:menu.heading>
                            @elseif($page->type === 'link')
                                <flux:navmenu.item :href="$page->url" :current="$page->active" class="data-current:bg-zinc-100">{{ $page->title }}</flux:navmenu.item>
                            @endif
                        @endforeach
                    </flux:navmenu>
                </flux:dropdown>
            @elseif($item->type === 'header')
                <span class="px-3 text-sm text-zinc-400">{{ $item->title }}</span>
            @elseif($item->type === 'link')
                <flux:navbar.item :href="$item->url" :current="$item->active" :icon="Icon::for($item->icon)">{{ $item->title }}</flux:navbar.item>
            @endif
        @endforeach
    </flux:navbar>

    <flux:spacer />

    @include('BlueAdminLayouts::partials.user-menu', ['placement' => 'header'])
</flux:header>
