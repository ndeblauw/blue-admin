<x-ba-admin-layout title="{{ $config->name_to_use }}" :showTitle="false">

    <flux:heading size="xl" level="1" class="flex justify-between items-center mb-2">
        <div>{{ $config->name_to_use }}</div>
        @if (View::exists('admin.'.$config->modelsname().'._form'))
            <flux:button href="{{ $config->getCreateUrl() }}" icon="plus" variant="filled" size="sm">{{ __('Create New') }}</flux:button>
        @endif
    </flux:heading>

    <flux:separator />

    @includeWhen(view()->exists(($view = 'admin.'.$config->modelsname().'._index_top')), $view)

    <div class="mt-4">
        <livewire:ba-index-table :config-class="get_class($config)" />
    </div>

    @includeWhen(view()->exists(($view = 'admin.'.$config->modelsname().'._index_bottom')), $view)

</x-ba-admin-layout>
