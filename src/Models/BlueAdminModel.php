<?php

namespace Ndeblauw\BlueAdmin\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Ndeblauw\BlueAdmin\Traits\GetRoutesTrait;

class BlueAdminModel
{
    use GetRoutesTrait;

    public $has_policy = false;

    public function modelname()
    {
        return Str::of($this->CLASS)->afterLast('\\');
    }

    public function modelsname()
    {
        return Str::of($this->CLASS)->afterLast('\\')->plural()->lower();
    }

    public function pathforAdminViews()
    {
        // TODO: enable setting it explicitly and then use that value
        return 'admin.'.strtolower(Str::plural($this->modelname()));
    }

    public function routename()
    {
        return strtolower(Str::plural($this->modelname()));
    }

    public function titleField()
    {
        return property_exists($this, 'title_field') ? $this->title_field : 'title';
    }

    /* ==|STUFF FOR INDEX VIEW|======================================================== */
    public function getUseAjaxIndex(): bool
    {
        return property_exists($this, 'use_ajax_index') ? (bool) $this->use_ajax_index : false;
    }

    public function getUseLivewireIndex(): bool
    {
        return property_exists($this, 'use_livewire_index') ? (bool) $this->use_livewire_index : false;
    }

    public function getIndexLoadList()
    {
        return property_exists($this, 'index_load') ? $this->index_load : [];
    }

    public function getIndexTableColumns()
    {
        return property_exists($this, 'indexTableColumns') ? $this->indexTableColumns : ['title'];
    }

    /**
     * @return array<string, array{label: string, sortable: bool, searchable: bool, cell_view: ?string}>
     */
    public function getLivewireIndexColumns(): array
    {
        $rawColumns = $this->getIndexTableColumns();
        $normalized = [];

        foreach ($rawColumns as $key => $definition) {
            if (is_int($key)) {
                $column = (string) $definition;
                $field = $column === 'title' ? (string) $this->titleField() : $column;
                $isRelation = str_contains($field, '.');

                $normalized[$field] = [
                    'label' => Str::headline(str_replace('.', ' ', $field)),
                    'sortable' => ! $isRelation,
                    'searchable' => true,
                    'cell_view' => null,
                ];

                continue;
            }

            $field = $key === 'title' ? (string) $this->titleField() : (string) $key;
            $isRelation = str_contains($field, '.');

            if (is_string($definition)) {
                $normalized[$field] = [
                    'label' => $definition,
                    'sortable' => ! $isRelation,
                    'searchable' => true,
                    'cell_view' => null,
                ];

                continue;
            }

            $normalized[$field] = [
                'label' => $definition['label'] ?? Str::headline(str_replace('.', ' ', $field)),
                'sortable' => $definition['sortable'] ?? (! $isRelation),
                'searchable' => $definition['searchable'] ?? true,
                'cell_view' => $definition['cell_view'] ?? null,
            ];
        }

        return $normalized;
    }

    public function getDefaultSortColumn(): string
    {
        if (property_exists($this, 'defaultSortColumn') && $this->defaultSortColumn !== '') {
            return (string) $this->defaultSortColumn;
        }

        foreach ($this->getLivewireIndexColumns() as $column => $meta) {
            if ($meta['sortable']) {
                return $column;
            }
        }

        return 'id';
    }

    public function getDefaultSortDirection(): string
    {
        $direction = property_exists($this, 'defaultSortDirection') ? (string) $this->defaultSortDirection : 'asc';

        return strtolower($direction) === 'desc' ? 'desc' : 'asc';
    }

    public function indexQuery(Builder $query): Builder
    {
        $loadList = $this->getIndexLoadList();

        if ($loadList !== []) {
            $query->with($loadList);
        }

        return $query;
    }

    public function applyIndexSearch(Builder $query, string $search, string $escaped): Builder
    {
        $searchableColumns = [];

        foreach ($this->getLivewireIndexColumns() as $column => $meta) {
            if ($meta['searchable']) {
                $searchableColumns[] = $column;
            }
        }

        if ($searchableColumns === []) {
            return $query;
        }

        return $query->where(function (Builder $subQuery) use ($searchableColumns, $escaped): void {
            foreach ($searchableColumns as $column) {
                if (str_contains($column, '.')) {
                    $relation = Str::beforeLast($column, '.');
                    $attribute = Str::afterLast($column, '.');

                    $subQuery->orWhereHas($relation, function (Builder $relationQuery) use ($attribute, $escaped): void {
                        $wrapped = $relationQuery->getGrammar()->wrap($attribute);
                        $relationQuery->whereRaw("{$wrapped} like ? escape '!'", ["%{$escaped}%"]);
                    });
                } else {
                    $wrapped = $subQuery->getGrammar()->wrap($column);
                    $subQuery->orWhereRaw("{$wrapped} like ? escape '!'", ["%{$escaped}%"]);
                }
            }
        });
    }

    /* ==|STUFF FOR SHOW VIEW|========================================================= */
    public function getShowLoadList()
    {
        return property_exists($this, 'show_load') ? $this->show_load : [];
    }

    public function getAttributesToShow()
    {
        return property_exists($this, 'attributesToShow') ? $this->attributesToShow : null;
    }

    // Stuff for policies --------------------------------------------------------------
    public function usePolicy()
    {
        // Check if policy is explicitly enabled for this model -> return true
        if ($this->has_policy) {
            return true;
        }

        // Check if globally enabled in config
        if (! config('blue-admin.use_model_policies', false)) {
            return false;
        }

        return true;
    }
}
