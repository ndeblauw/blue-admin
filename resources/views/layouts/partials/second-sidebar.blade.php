<flux:navlist class="me-10 w-[220px] shrink-0 pb-4 max-lg:hidden" data-second-bar>
    @foreach($items as $item)
        @if($item->type === 'separator')
            <flux:separator variant="subtle" class="my-4" />
        @elseif($item->type === 'header')
            <div class="px-3 pt-4 pb-1 text-xs font-medium text-zinc-400">{{ $item->title }}</div>
        @elseif($item->type === 'link')
            <flux:navlist.item :href="$item->url" :current="$item->active">{{ $item->title }}</flux:navlist.item>
        @endif
    @endforeach
</flux:navlist>
