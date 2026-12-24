<x-ba-admin-layout :title="__('Edit').' '.$config->name_to_use.' '.$model->getKey()">
    <form action="{{ $config->getUpdateUrl($model->getKey()) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <flux:card>
            @bind($model)
            @includeFirst([$config->pathforAdminViews().'._form', 'BlueAdminGeneric::_form_not_found'], ['ba_form_create' => false])
            @endbind
            @include('BlueAdminGeneric::_form_footer', ['label' => __('Update')])
        </flux:card>
    </form>
</x-ba-admin-layout>
