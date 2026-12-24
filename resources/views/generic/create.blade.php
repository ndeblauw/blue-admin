@php($title = $config->singularName() ? __('New :name', ['name' => $config->singularName()]) : __('Create').' '.$config->name_to_use)
@php($model ??= null)
<x-ba-admin-layout :title="$title" :showTitle="false">
    <form action="{{ $config->getStoreUrl() }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="_blueadmin_form" value="1">

        <flux:card variant="soft" body="inset">
            <flux:card.header class="py-3">
                <flux:heading size="lg" level="1" class="line-clamp-1" :title="$title">{{ $title }}</flux:heading>
            </flux:card.header>

            <flux:card.body>
                @bind(new ($config->CLASS))
                @includeFirst([$config->pathforAdminViews().'._form', 'BlueAdminGeneric::_form_not_found'], ['ba_form_create' => true])
                @endbind
            </flux:card.body>
            @include('BlueAdminGeneric::_form_footer', ['label' => __('Create')])
        </flux:card>
    </form>
</x-ba-admin-layout>
