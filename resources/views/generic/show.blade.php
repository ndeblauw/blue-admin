@php
    $user = auth()->user();
    $isUser = $model::class === ltrim((string) config('auth.providers.users.model'), '\\');
    $canImpersonate = $isUser && Route::has('loginas') && $user && method_exists($user, 'isAdmin') && $user->isAdmin() === true;
    $recordTitle = \Ndeblauw\BlueAdmin\Support\DisplayValue::for(data_get($model, $config->titleField()) ?? data_get($model, 'name') ?? $model->getKey());

    // The key is shown above the title, so it is only listed when the config class asks for it.
    if ($config->getAttributesToShow() === null) {
        $attributesToShow = array_diff($attributesToShow, [$model->getKeyName()]);
    }

    $dates = $model->usesTimestamps() ? array_filter([
        ['column' => $model->getUpdatedAtColumn(), 'label' => __('Last updated')],
        ['column' => $model->getCreatedAtColumn(), 'label' => __('Created')],
    ], fn (array $date): bool => $date['column'] !== null) : [];
@endphp
<x-ba-admin-layout :title="__('Details for').' '.$recordTitle" :showTitle="false">
    <flux:card variant="muted" body="divided">
        <flux:card.header class="gap-y-1 border-accent pt-3.5 pb-4 max-sm:flex max-sm:flex-wrap">
            <div class="flex items-center gap-2">
                <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Details for') }}</span>
                {{-- Browsers only offer the clipboard API over https, copying a selected field also works on a local http site. --}}
                <flux:button.group
                    data-record-key
                    x-data="{
                        copied: null,
                        copy(button) {
                            const field = document.createElement('textarea');
                            field.value = button.dataset.copy;
                            document.body.append(field);
                            field.select();
                            this.copied = document.execCommand('copy') ? button.dataset.copy : null;
                            field.remove();
                            button.focus({ preventScroll: true });
                            setTimeout(() => this.copied = null, 2000);
                        },
                    }"
                >
                    <flux:tooltip :content="__('Copy ID')">
                        <flux:button size="xs" :aria-label="__('Copy ID')" :data-copy="$model->getKey()" x-on:click="copy($el)">
                            <span class="flex w-3.5 justify-center font-normal text-zinc-500 dark:text-zinc-400">
                                <span x-show="copied !== $el.closest('button').dataset.copy">{{ __('ID') }}</span>
                                <flux:icon.check class="size-3.5" x-show="copied === $el.closest('button').dataset.copy" x-cloak />
                            </span>
                            <span class="text-accent-content tabular-nums">{{ $model->getKey() }}</span>
                        </flux:button>
                    </flux:tooltip>
                    <flux:tooltip :content="__('Copy link')">
                        <flux:button size="xs" square :aria-label="__('Copy link')" :data-copy="$config->getShowUrl($model->getKey())" x-on:click="copy($el)">
                            <flux:icon.link class="size-3.5 text-zinc-500 dark:text-zinc-400" x-show="copied !== $el.closest('button').dataset.copy" />
                            <flux:icon.check class="size-3.5" x-show="copied === $el.closest('button').dataset.copy" x-cloak />
                        </flux:button>
                    </flux:tooltip>
                </flux:button.group>
            </div>

            <flux:card.actions class="max-sm:my-0 max-sm:ms-auto max-sm:flex-wrap max-sm:justify-end">
                @if($canImpersonate)
                    <flux:button :href="route('loginas', ['user' => $model])" icon="shield-exclamation" size="sm">{{ __('Impersonate') }}</flux:button>
                @endif
                <x-ba-delete-button :action="$config->getDestroyUrl($model->getKey())" />
                @if(View::exists('admin.'.$config->modelsname().'._form'))
                    <flux:button :href="$config->getEditUrl($model->getKey())" icon="pencil" icon:class="text-accent-content" size="sm">{{ __('Edit') }}</flux:button>
                @endif
            </flux:card.actions>

            <flux:heading size="lg" level="1" class="line-clamp-1 max-sm:w-full" :title="$recordTitle">{{ $recordTitle }}</flux:heading>
        </flux:card.header>

        <flux:card.body class="p-0">
            <dl class="divide-y divide-zinc-900/5 py-2.5 sm:grid sm:grid-cols-[minmax(9rem,max-content)_minmax(0,1fr)] dark:divide-white/10">
                @foreach($attributesToShow as $attribute)
                    @php($value = \Ndeblauw\BlueAdmin\Support\DisplayValue::for(data_get($model, $attribute)))
                    <div class="px-6 py-2.5 sm:col-span-2 sm:grid sm:grid-cols-subgrid sm:items-baseline sm:gap-x-4">
                        <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ Str::headline($attribute) }}</dt>
                        <dd class="mt-1 text-sm wrap-anywhere text-zinc-800 sm:mt-0 sm:pe-18 dark:text-white">
                            @if($value === '')
                                <span class="text-xs text-zinc-400 italic dark:text-zinc-500" data-empty>{{ __('Empty') }}</span>
                            @else
                                {{ $value }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </flux:card.body>

        @if($dates !== [])
            <flux:card.footer class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2.5 text-xs text-zinc-500 sm:justify-end dark:text-zinc-400">
                @foreach($dates as $date)
                    @unless($loop->first)
                        <span class="size-1 rounded-full bg-accent max-sm:hidden" aria-hidden="true"></span>
                    @endunless
                    <div class="flex flex-wrap items-center gap-x-1.5" data-record-date="{{ $date['column'] }}">
                        <span>{{ $date['label'] }}</span>
                        @if($value = $model->getAttribute($date['column']))
                            <time class="font-medium text-zinc-800 tabular-nums dark:text-white" datetime="{{ $value->toIso8601String() }}" title="{{ $value }}">{{ $value->format('Y-m-d H:i') }}</time>
                            <span>{{ $value->diffForHumans() }}</span>
                        @else
                            <span class="text-zinc-400 italic dark:text-zinc-500">{{ __('Not recorded') }}</span>
                        @endif
                    </div>
                @endforeach
            </flux:card.footer>
        @endif
    </flux:card>
</x-ba-admin-layout>
