@php($recordTitle = \Ndeblauw\BlueAdmin\Support\DisplayValue::title($config, $model))
<x-ba-admin-layout :title="__('Edit').' '.$recordTitle" :showTitle="false">
    <form action="{{ $config->getUpdateUrl($model->getKey()) }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="_blueadmin_form" value="1">
        @method('PUT')

        <flux:card variant="soft" body="inset">
            <flux:card.header class="gap-y-1 pt-2.5 pb-3">
                <div class="flex h-6 items-center gap-1.5 text-xs text-zinc-400" data-record-key>
                    <span>{{ __('Edit') }}</span>
                    <span class="tabular-nums">{{ __('ID') }} {{ $model->getKey() }}</span>
                </div>
                <flux:heading size="lg" level="1" class="line-clamp-1" :title="$recordTitle">{{ $recordTitle }}</flux:heading>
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
