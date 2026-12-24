<flux:navbar scrollable class="-mb-px max-lg:hidden" data-second-bar>
    @foreach($items as $item)
        @if($item->type === 'separator')
            <flux:separator vertical variant="subtle" class="mx-2 my-2" />
        @elseif($item->type === 'header')
            <span class="px-3 text-sm whitespace-nowrap text-zinc-400">{{ $item->title }}</span>
        @elseif($item->type === 'link')
            <flux:navbar.item :href="$item->url" :current="$item->active">{{ $item->title }}</flux:navbar.item>
        @endif
    @endforeach
</flux:navbar>
