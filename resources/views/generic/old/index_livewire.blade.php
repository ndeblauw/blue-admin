<x-ba-admin-layout>

    <div class="flex flex-col">
        <div class="-my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
            <div class="py-2 align-middle inline-block min-w-full sm:px-6 lg:px-8">
                <div class="shadow overflow-hidden border-t-2 border-{{ $config->color ?? 'blue-200' }} sm:rounded-b-lg">

                    <div class="bg-gray-50 px-6 flex justify-between">
                        <div class="text-left font-bold text-gray-500 uppercase tracking-wider py-5">
                            {{ $config->name_to_use }}
                        </div>
                        <div class="my-auto text-sm font-medium flex gap-x-4">
                            @if (View::exists('admin.'.$config->modelsname().'._form'))
                                <x-ba-admin-button href="{{ $config->getCreateUrl() }}" class="py-1 bg-green-500 text-xs my-auto">
                                    {{ __('Create New') }}
                                </x-ba-admin-button>
                            @endif
                        </div>
                    </div>

                    @includeWhen(view()->exists(($view = 'admin.'.$config->modelsname().'._index_top')), $view)

                    <div class="bg-white p-4">
                        <livewire:ba-index-table :config-class="get_class($config)" />
                    </div>

                    @includeWhen(view()->exists(($view = 'admin.'.$config->modelsname().'._index_bottom')), $view)

                </div>
            </div>
        </div>
    </div>

</x-ba-admin-layout>
