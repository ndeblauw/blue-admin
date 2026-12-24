@php
    $user = auth()->user();
    $isUser = $model::class === ltrim((string) config('auth.providers.users.model'), '\\');
    $canImpersonate = $isUser && Route::has('loginas') && $user && method_exists($user, 'isAdmin') && $user->isAdmin() === true;
    $recordTitle = data_get($model, $config->titleField()) ?? data_get($model, 'name') ?? $model->getKey();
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

    <flux:card>
        <dl class="divide-y divide-zinc-200 dark:divide-white/10">
            @foreach($attributesToShow as $attribute)
                <div class="py-3 sm:grid sm:grid-cols-5 sm:gap-4">
                    <dt class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ Str::headline($attribute) }}</dt>
                    <dd class="mt-1 text-sm break-words text-zinc-800 sm:col-span-4 sm:mt-0 dark:text-white">{{ \Ndeblauw\BlueAdmin\Support\DisplayValue::for(data_get($model, $attribute)) }}</dd>
                </div>
            @endforeach
        </dl>
    </flux:card>

    <flux:text size="sm" class="mt-2 text-end">
        {{ __('Last updated') }} {{ $model->updated_at?->diffForHumans() ?? '-' }} ({{ $model->updated_at ?? '-' }})
        | {{ __('Created') }} {{ $model->created_at?->diffForHumans() ?? '-' }} ({{ $model->created_at ?? '-' }})
    </flux:text>
</x-ba-admin-layout>
