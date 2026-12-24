<flux:breadcrumbs class="mb-6 flex-wrap">
    <flux:breadcrumbs.item href="/" icon="home" aria-label="Home" />

    @foreach($trail as $item)
        <flux:breadcrumbs.item :href="$loop->last ? null : $item['url']">{{ $item['title'] }}</flux:breadcrumbs.item>
    @endforeach
</flux:breadcrumbs>
