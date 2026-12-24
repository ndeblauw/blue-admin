@php($model ??= null)
<x-ba-admin-layout :title="__('Create').' '.$config->name_to_use">
    <form action="{{ $config->getStoreUrl() }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="_blueadmin_form" value="1">

        <flux:card variant="muted" body="divided">
            <flux:card.body>
                @includeFirst([$config->pathforAdminViews().'._form', 'BlueAdminGeneric::_form_not_found'], ['ba_form_create' => true])
            </flux:card.body>
            @include('BlueAdminGeneric::_form_footer', ['label' => __('Create')])
        </flux:card>
    </form>
</x-ba-admin-layout>
