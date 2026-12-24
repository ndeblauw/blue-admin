@php
    $user = auth()->user();
    $isUser = $model::class === ltrim((string) config('auth.providers.users.model'), '\\');
    $canImpersonate = $isUser && Route::has('loginas') && $user && method_exists($user, 'isAdmin') && $user->isAdmin() === true;
    $recordTitle = data_get($model, $config->titleField()) ?? data_get($model, 'name') ?? $model->getKey();

    // The footer already shows the key, so it is only listed when the config class asks for it.
    if ($config->getAttributesToShow() === null) {
        $attributesToShow = array_diff($attributesToShow, [$model->getKeyName()]);
    }

    $dates = $model->usesTimestamps() ? array_filter([
        ['column' => $model->getUpdatedAtColumn(), 'label' => __('Updated'), 'icon' => 'pencil-square'],
        ['column' => $model->getCreatedAtColumn(), 'label' => __('Created'), 'icon' => 'plus-circle'],
    ], fn (array $date): bool => $date['column'] !== null) : [];
@endphp
<x-ba-admin-layout :title="__('Details for').' '.\Ndeblauw\BlueAdmin\Support\DisplayValue::for($recordTitle)">
    <x-slot name="actions">
        @if($canImpersonate)
            <flux:button :href="route('loginas', ['user' => $model])" icon="shield-exclamation" size="sm">{{ __('Impersonate') }}</flux:button>
        @endif
        @if(View::exists('admin.'.$config->modelsname().'._form'))
            <flux:button :href="$config->getEditUrl($model->getKey())" icon="pencil" variant="primary" size="sm">{{ __('Edit') }}</flux:button>
        @endif
        <x-ba-delete-button :action="$config->getDestroyUrl($model->getKey())" />
    </x-slot>

    <flux:card variant="muted" body="divided">
        <flux:card.body class="py-2">
            <dl class="divide-y divide-zinc-200 dark:divide-white/10">
                @foreach($attributesToShow as $attribute)
                    <div class="py-3 sm:grid sm:grid-cols-[12.5rem_minmax(0,1fr)] sm:gap-4">
                        <dt class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ Str::headline($attribute) }}</dt>
                        <dd class="mt-1 text-sm wrap-anywhere text-zinc-800 sm:mt-0 dark:text-white">{{ \Ndeblauw\BlueAdmin\Support\DisplayValue::for(data_get($model, $attribute)) }}</dd>
                    </div>
                @endforeach
            </dl>
        </flux:card.body>

        <flux:card.footer class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 py-2.5 text-xs text-zinc-500 dark:text-zinc-400">
            {{-- Browsers only offer the clipboard API over https, copying a selection also works on a local http site. --}}
            <div
                class="flex items-center gap-0.5"
                data-record-key
                x-data="{ copied: false }"
            >
                <span>#<span x-ref="key">{{ $model->getKey() }}</span></span>
                <flux:tooltip :content="__('Copy ID')">
                    <flux:button
                        variant="subtle"
                        size="xs"
                        square
                        class="size-5!"
                        :aria-label="__('Copy ID')"
                        x-on:click="getSelection().selectAllChildren($refs.key); copied = document.execCommand('copy'); getSelection().removeAllRanges(); setTimeout(() => copied = false, 2000)"
                    >
                        <flux:icon.square-2-stack class="size-3.5 text-zinc-400" x-show="! copied" />
                        <flux:icon.check class="size-3.5" x-show="copied" x-cloak />
                    </flux:button>
                </flux:tooltip>
            </div>

            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                @foreach($dates as $date)
                    @unless($loop->first)
                        <span class="text-zinc-400 max-sm:hidden" aria-hidden="true">·</span>
                    @endunless
                    <div class="flex items-center gap-1.5" data-record-date="{{ $date['column'] }}">
                        <flux:tooltip :content="$date['label']">
                            <flux:icon :name="$date['icon']" class="size-3.5 text-zinc-400" />
                        </flux:tooltip>
                        @if($value = $model->getAttribute($date['column']))
                            <span class="font-medium text-zinc-800 dark:text-white">{{ $value }}</span>
                            <span class="text-zinc-400">{{ $value->diffForHumans() }}</span>
                        @else
                            <span class="text-zinc-400">{{ __('Not recorded') }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </flux:card.footer>
    </flux:card>
</x-ba-admin-layout>
