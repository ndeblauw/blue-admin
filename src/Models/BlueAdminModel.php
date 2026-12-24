<?php

namespace Ndeblauw\BlueAdmin\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use Ndeblauw\BlueAdmin\Traits\GetRoutesTrait;

class BlueAdminModel
{
    use GetRoutesTrait;

    public $has_policy = false;

    /** @var array<class-string<Model>, array<int, string>> */
    private array $databaseColumns = [];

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

    /** The plural name for use inside a sentence. Words such as NCP keep their capitals. */
    public function pluralName(): string
    {
        return (string) preg_replace_callback(
            '/\b\p{Lu}(?=\p{Ll}+\b)/u',
            fn (array $match): string => Str::lower($match[0]),
            (string) $this->name_to_use,
        );
    }

    public function singularName(): ?string
    {
        return property_exists($this, 'singular_name') ? $this->singular_name : null;
    }

    /* ==|STUFF FOR INDEX VIEW|======================================================== */
    public function getIndexLoadList()
    {
        return property_exists($this, 'index_load') ? $this->index_load : [];
    }

    public function getIndexTableColumns()
    {
        return property_exists($this, 'indexTableColumns') ? $this->indexTableColumns : ['title'];
    }

    /**
     * @return array<string, array{label: string, sortable: bool, searchable: bool, cell_view: ?string, align: string}>
     */
    public function getLivewireIndexColumns(): array
    {
        $rawColumns = $this->getIndexTableColumns();
        $normalized = [];

        foreach ($rawColumns as $key => $definition) {
            $name = (string) (is_int($key) ? $definition : $key);
            $field = $name === 'title' ? (string) $this->titleField() : $name;
            $settings = is_array($definition) ? $definition : [];
            $label = is_int($key) || is_array($definition) ? null : $definition;

            $normalized[$field] = [
                'label' => $label ?? $settings['label'] ?? Str::headline(str_replace('.', ' ', $field)),
                'sortable' => $settings['sortable'] ?? $this->isSortable($field),
                'searchable' => $settings['searchable'] ?? $this->isDatabaseColumn($field),
                'cell_view' => $settings['cell_view'] ?? null,
                'align' => $settings['align'] ?? 'start',
            ];
        }

        return $normalized;
    }

    /** Only a belongsTo relation has one value per record to sort by. */
    private function isSortable(string $field): bool
    {
        if (! str_contains($field, '.')) {
            return $this->isDatabaseColumn($field);
        }

        return $this->belongsToRelation($field) !== null && $this->isDatabaseColumn($field);
    }

    private function belongsToRelation(string $field): ?BelongsTo
    {
        $name = Str::beforeLast($field, '.');
        $model = new $this->CLASS;

        if (! $model->isRelation($name)) {
            return null;
        }

        $relation = $model->{$name}();

        return $relation instanceof BelongsTo && ! $relation instanceof MorphTo ? $relation : null;
    }

    /** SQL cannot sort or search accessors, so this follows relations and looks in the table itself. */
    private function isDatabaseColumn(string $field): bool
    {
        $segments = explode('.', $field);
        $column = array_pop($segments);
        $model = new $this->CLASS;

        foreach ($segments as $segment) {
            $relation = $model->isRelation($segment) ? $model->{$segment}() : null;

            if (! $relation instanceof Relation || $relation instanceof MorphTo) {
                return false;
            }

            $model = $relation->getRelated();
        }

        return in_array($column, $this->databaseColumns($model), true);
    }

    /** @return array<int, string> */
    private function databaseColumns(Model $model): array
    {
        return $this->databaseColumns[$model::class] ??= $model->getConnection()
            ->getSchemaBuilder()
            ->getColumnListing($model->getTable());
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

        return (new $this->CLASS)->getKeyName();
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

    public function applyIndexSort(Builder $query, string $column, string $direction): Builder
    {
        $relation = str_contains($column, '.') ? $this->belongsToRelation($column) : null;

        if ($relation === null) {
            return $query->orderBy($column, $direction);
        }

        $relatedValue = $relation->getRelationExistenceQuery(
            $relation->getRelated()->newQuery(),
            $query,
            [Str::afterLast($column, '.')],
        );

        return $query->orderBy($relatedValue, $direction);
    }

    public function applyIndexSearch(Builder $query, string $search, string $escaped): Builder
    {
        $searchableColumns = [];

        foreach ($this->getLivewireIndexColumns() as $column => $meta) {
            if ($meta['searchable']) {
                $searchableColumns[] = $column;
            }
        }

        $searchesKey = $this->isKeySearch($query->getModel(), $search);

        if ($searchableColumns === [] && ! $searchesKey) {
            return $query;
        }

        return $query->where(function (Builder $subQuery) use ($searchableColumns, $search, $escaped, $searchesKey): void {
            if ($searchesKey) {
                $keyName = $subQuery->getModel()->getQualifiedKeyName();

                str_starts_with($search, '#')
                    ? $subQuery->orWhere($keyName, substr($search, 1))
                    : $subQuery->orWhereLike($keyName, "%{$search}%");
            }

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

    /** '#17' is the exact key and '17' a part of it. MySQL reads '17x' as 17, so a numeric key needs digits only. */
    private function isKeySearch(Model $model, string $search): bool
    {
        $pattern = $model->getKeyType() === 'int' ? '/^#?\d{1,18}$/' : '/^#?[\w-]+$/';

        return preg_match($pattern, $search) === 1;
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
