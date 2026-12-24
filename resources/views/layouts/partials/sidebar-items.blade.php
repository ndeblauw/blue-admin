@use('Ndeblauw\BlueAdmin\View\Components\Adminui\Icon')

@foreach($items as $item)
    @if($item->type === 'separator')
        <flux:separator variant="subtle" class="my-2" />
    @elseif($item->type === 'header')
        <div class="px-3 pt-4 pb-1 text-xs font-medium text-zinc-400">{{ $item->title }}</div>
    @elseif($item->type === 'group')
        <flux:sidebar.group expandable :expanded="$item->active" :heading="$item->title" :icon="Icon::for($item->icon)">
            @include('BlueAdminLayouts::partials.sidebar-items', ['items' => $item->items])
        </flux:sidebar.group>
    @else
        <flux:sidebar.item :href="$item->url" :current="$item->active" :icon="Icon::for($item->icon)">{{ $item->title }}</flux:sidebar.item>
    @endif
@endforeach
