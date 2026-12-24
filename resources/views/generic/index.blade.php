@php($viewPath = 'admin.'.$config->modelsname())
<x-ba-admin-layout :title="$config->name_to_use" :show-breadcrumbs="false">
    @if(View::exists("{$viewPath}._form"))
        <x-slot name="actions">
            <flux:button :href="$config->getCreateUrl()" icon="plus" variant="primary" size="sm">{{ $config->singularName() ? __('New :name', ['name' => $config->singularName()]) : __('Create New') }}</flux:button>
        </x-slot>
    @endif

    @includeIf("{$viewPath}._index_top")

    <livewire:ba-index-table :config-class="get_class($config)" />

    @includeIf("{$viewPath}._index_bottom")
</x-ba-admin-layout>
