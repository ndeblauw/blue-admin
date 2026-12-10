<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div class="w-full sm:w-80">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                placeholder="{{ __('Search...') }}"
                clearable
                size="sm"
            />
        </div>

        <div class="flex items-center gap-3">
            @if ($filtersView)
                @include($filtersView)
            @endif

            <div class="flex items-center gap-2 text-sm text-zinc-500">
                <span>{{ __('Show') }}</span>
                <flux:select wire:model.live="perPage" size="sm" class="w-20">
                    @foreach ($perPageOptions as $option)
                        <flux:select.option :value="$option">{{ $option }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </div>
    </div>

    <div class="relative">
        <flux:table :paginate="$models" wire:loading.class="opacity-50 pointer-events-none">
            <flux:table.columns>
                @foreach ($columns as $columnKey => $column)
                    @if ($column['sortable'])
                        <flux:table.column
                            wire:key="col-{{ $columnKey }}"
                            sortable
                            :sorted="$activeSortBy === $columnKey"
                            :direction="$activeSortDirection"
                            wire:click="sort('{{ $columnKey }}')"
                            class="cursor-pointer"
                        >
                            {{ $column['label'] }}
                        </flux:table.column>
                    @else
                        <flux:table.column wire:key="col-{{ $columnKey }}">
                            {{ $column['label'] }}
                        </flux:table.column>
                    @endif
                @endforeach
                <flux:table.column align="end"></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($models as $model)
                    @if ($rowView)
                        @include($rowView, ['model' => $model, 'config' => $config, 'hasForm' => $hasForm])
                    @else
                        <flux:table.row :key="$model->getKey()" class="hover:bg-zinc-50">
                            @foreach ($columns as $columnKey => $column)
                                <flux:table.cell :variant="$loop->first ? 'strong' : null">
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
                                </flux:table.cell>
                            @endforeach
                            <flux:table.cell align="end" class="font-medium">
                                <a href="{{ $config->getShowUrl($model->getKey()) }}" class="text-indigo-600 hover:text-indigo-900 @if ($hasForm) mr-4 @endif">Details</a>
                                @if ($hasForm)
                                    <a href="{{ $config->getEditUrl($model->getKey()) }}" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @endif
                @empty
                    <flux:table.row>
                        <flux:table.cell :colspan="count($columns) + 1" class="text-center text-zinc-500 py-8">
                            {{ __('No results found.') }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>
</div>
