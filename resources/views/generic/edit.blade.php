@php($title = __('Edit').' '.$config->name_to_use.' '.$model->getKey())
<x-ba-admin-layout :title="$title" :showTitle="false">
    <form action="{{ $config->getUpdateUrl($model->getKey()) }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="_blueadmin_form" value="1">
        @method('PUT')

        <flux:card variant="soft" body="inset">
            <flux:card.header class="py-3">
                <flux:heading size="lg" level="1" class="line-clamp-1" :title="$title">{{ $title }}</flux:heading>
            </flux:card.header>

            <flux:card.body>
                @bind($model)
                @includeFirst([$config->pathforAdminViews().'._form', 'BlueAdminGeneric::_form_not_found'], ['ba_form_create' => false])
                @endbind
            </flux:card.body>
            @include('BlueAdminGeneric::_form_footer', ['label' => __('Update')])
        </flux:card>
    </form>
</x-ba-admin-layout>
