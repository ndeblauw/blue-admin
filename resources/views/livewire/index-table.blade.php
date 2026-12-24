<div>
    <div class="@container mb-4 flex flex-wrap items-center gap-2">
        <div class="w-full sm:w-80">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                icon:variant="micro"
                :placeholder="__('Search :name...', ['name' => $config->pluralName()])"
                clearable
                size="sm"
            />
        </div>

        @if ($filtersView)
            @include($filtersView)
        @endif

        @php
            $recordCount = $unfilteredTotal ?? $models->total();
            $recordName = $recordCount === 1 ? $config->singularName() ?? __('result') : $config->pluralName();
            $shown = $models->hasPages() && $models->total() > 0
                ? __(':first to :last of :total', ['first' => $models->firstItem(), 'last' => $models->lastItem(), 'total' => $models->total()])
                : $models->total();
        @endphp
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-zinc-500 sm:ms-auto dark:text-zinc-400">
            <span aria-live="polite">
                @if ($unfilteredTotal === null)
                    {{ $shown }} {{ $recordName }}
                @else
                    {{ __(':shown found, :total :name in total', ['shown' => $shown, 'total' => $unfilteredTotal, 'name' => $recordName]) }}
                @endif
            </span>

            @if ($models->hasPages())
                {{-- Flux picks page numbers or only arrows by its own width. Here it follows the width of the toolbar, and the text above replaces its own. --}}
                <flux:pagination :paginator="$models" class="[container-type:normal]! border-t-0! pt-0! [&>div:first-child]:hidden" />
            @endif

            <label class="flex items-center gap-2">
                <span>{{ __('Show') }}</span>
                <flux:select wire:model.live="perPage" size="sm" class="w-20">
                    @foreach ($perPageOptions as $option)
                        <flux:select.option :value="$option">{{ $option }}</flux:select.option>
                    @endforeach
                </flux:select>
            </label>
        </div>
    </div>

    <flux:card class="[--flux-card-padding:1rem]">
        {{-- Cells shrink and cut off their text, so the table always fits and the actions stay in view. A narrow table keeps the key, the first column and the actions. --}}
        <flux:table
            bleed
            container:class="@container overflow-hidden"
            :class="$rowView ? '' : 'w-full table-auto! @max-xl:[&_tr>*:nth-child(n+3):not(:last-child)]:hidden'"
            wire:loading.class="opacity-50 pointer-events-none"
        >
            <flux:table.columns class="bg-zinc-50 dark:bg-white/5 [&_th]:py-2.5 [&_th]:whitespace-normal [&_.group\/end-align_[data-flux-table-sortable]]:pe-0">
                @foreach ($columns as $columnKey => $column)
                    @if ($column['sortable'])
                        <flux:table.column
                            wire:key="col-{{ $columnKey }}"
                            :align="$column['align']"
                            sortable
                            :sorted="$activeSortBy === $columnKey"
                            :direction="$activeSortDirection"
                            :aria-sort="$activeSortBy === $columnKey ? ($activeSortDirection === 'asc' ? 'ascending' : 'descending') : null"
                            wire:click="sort('{{ $columnKey }}')"
                            class="cursor-pointer hover:bg-zinc-100 dark:hover:bg-white/10 [&_button]:cursor-pointer [&_.opacity-0]:opacity-40 {{ $columnKey === $keyName ? 'w-px pe-1! text-xs! text-zinc-400! [&_.opacity-0]:hidden' : '' }}"
                        >
                            {{ $column['label'] }}
                        </flux:table.column>
                    @else
                        <flux:table.column wire:key="col-{{ $columnKey }}" :align="$column['align']">
                            {{ $column['label'] }}
                        </flux:table.column>
                    @endif
                @endforeach
                <flux:table.column align="end" class="w-px"><span class="sr-only">{{ __('Actions') }}</span></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @php($titleColumn = array_key_first(\Illuminate\Support\Arr::except($columns, $keyName)))
                @forelse ($models as $model)
                    @if ($rowView)
                        @include($rowView, ['model' => $model, 'config' => $config, 'hasForm' => $hasForm])
                    @else
                        <flux:table.row
                            :key="$model->getKey()"
                            class="h-12 cursor-pointer hover:bg-zinc-50 dark:hover:bg-white/5"
                            x-on:click="$event.target.closest('a, button, input, select, textarea, label, form, dialog, [popover]') || getSelection().toString() || $el.querySelector('[data-row-details]').click()"
                        >
                            @foreach ($columns as $columnKey => $column)
                                @if ($columnKey === $keyName && ! $column['resolved_cell_view'])
                                    <flux:table.cell class="pe-1!">
                                        <div class="max-w-16 truncate text-[11px] text-zinc-400 tabular-nums" title="{{ $model->getKey() }}">#{{ $model->getKey() }}</div>
                                    </flux:table.cell>
                                @else
                                    @php($value = $column['resolved_cell_view'] ? null : \Ndeblauw\BlueAdmin\Support\DisplayValue::for(data_get($model, $columnKey)))
                                    <flux:table.cell :variant="$columnKey === $titleColumn ? 'strong' : null" class="{{ $column['align'] === 'end' ? 'text-end tabular-nums' : '' }}">
                                        <div class="grid grid-cols-[minmax(0,max-content)] {{ $column['align'] === 'end' ? 'justify-end' : '' }}">
                                            <div class="max-w-96 truncate" @if (is_scalar($value)) title="{{ $value }}" @endif>
                                                @if ($column['resolved_cell_view'])
                                                    @include($column['resolved_cell_view'], ['model' => $model, 'config' => $config])
                                                @else
                                                    {{ $value }}
                                                @endif
                                            </div>
                                        </div>
                                    </flux:table.cell>
                                @endif
                            @endforeach
                            <flux:table.cell align="end" class="py-2">
                                <div class="flex justify-end gap-1">
                                    {{-- A click on the row opens the details, so hovering the row highlights that button. --}}
                                    <flux:button
                                        :href="$config->getShowUrl($model->getKey())"
                                        :tooltip="__('Details')"
                                        :aria-label="__('Details')"
                                        icon="eye"
                                        variant="subtle"
                                        size="xs"
                                        class="size-7! in-[tr:hover:not(:has(a:hover))]:bg-zinc-800/5 in-[tr:hover:not(:has(a:hover))]:text-zinc-800 dark:in-[tr:hover:not(:has(a:hover))]:bg-white/15 dark:in-[tr:hover:not(:has(a:hover))]:text-white"
                                        data-row-details
                                    />
                                    @if ($hasForm)
                                        <flux:button
                                            :href="$config->getEditUrl($model->getKey())"
                                            :tooltip="__('Edit')"
                                            :aria-label="__('Edit')"
                                            icon="pencil-square"
                                            variant="subtle"
                                            size="xs"
                                            class="size-7!"
                                        />
                                    @endif
                                </div>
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
    </flux:card>
</div>
