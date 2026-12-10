<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div class="w-full sm:w-80">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('Search...') }}"
                class="block w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-1.5 text-sm text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
            />
        </div>

        <div class="flex items-center gap-3">
            @if ($filtersView)
                @include($filtersView)
            @endif

            <div class="flex items-center gap-2 text-sm text-gray-500">
                <span>{{ __('Show') }}</span>
                <select
                    wire:model.live="perPage"
                    class="rounded-md border border-gray-300 bg-white px-2 py-1 text-sm text-gray-700 focus:border-indigo-500 focus:ring-indigo-500"
                >
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200" wire:loading.class="opacity-50 pointer-events-none">
            <thead class="bg-gray-50">
                <tr>
                    @foreach ($columns as $columnKey => $column)
                        <th wire:key="col-{{ $columnKey }}" scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            @if ($column['sortable'])
                                <button type="button" wire:click="sort('{{ $columnKey }}')" class="inline-flex items-center gap-1 uppercase tracking-wider hover:text-gray-700">
                                    <span>{{ $column['label'] }}</span>
                                    @if ($activeSortBy === $columnKey)
                                        <span>{{ $activeSortDirection === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </button>
                            @else
                                {{ $column['label'] }}
                            @endif
                        </th>
                    @endforeach
                    <th scope="col" class="relative px-6 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
                @forelse ($models as $model)
                    @if ($rowView)
                        @include($rowView, ['model' => $model, 'config' => $config, 'hasForm' => $hasForm])
                    @else
                        <tr wire:key="row-{{ $model->getKey() }}" class="@if ($loop->odd) bg-white @else bg-gray-50 @endif hover:bg-gray-100">
                            @foreach ($columns as $columnKey => $column)
                                <td class="px-6 py-3 whitespace-nowrap text-sm font-medium text-gray-900">
                                    @if ($column['resolved_cell_view'])
                                        @include($column['resolved_cell_view'], ['model' => $model, 'config' => $config])
                                    @else
                                        @php $value = data_get($model, $columnKey); @endphp
                                        @if (is_bool($value))
                                            {{ $value ? __('Yes') : __('No') }}
                                        @else
                                            {{ $value }}
                                        @endif
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-6 py-3 whitespace-nowrap text-right text-sm font-medium">
                                <a href="{{ $config->getShowUrl($model->getKey()) }}" class="text-indigo-600 hover:text-indigo-900 @if ($hasForm) mr-4 @endif">Details</a>
                                @if ($hasForm)
                                    <a href="{{ $config->getEditUrl($model->getKey()) }}" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="{{ count($columns) + 1 }}" class="px-6 py-8 text-center text-sm text-gray-500">
                            {{ __('No results found.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($models->hasPages())
        <div class="mt-4">
            {{ $models->links() }}
        </div>
    @endif
</div>
