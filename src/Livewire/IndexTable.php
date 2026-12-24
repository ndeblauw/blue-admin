<?php

namespace Ndeblauw\BlueAdmin\Livewire;

use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Ndeblauw\BlueAdmin\Models\BlueAdminModel;
use Spatie\Permission\Models\Permission;

class IndexTable extends Component
{
    use WithPagination;

    private const ALLOWED_PER_PAGE = [10, 25, 50, 100];

    #[Locked]
    public string $configClass;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $sortBy = '';

    #[Url(except: '')]
    public string $sortDirection = '';

    #[Url(except: 25)]
    public int $perPage = 25;

    public function mount(string $configClass): void
    {
        $this->configClass = $configClass;

        $config = $this->resolveConfig();
        $this->authorizeViewAny($config);

        if (! in_array($this->perPage, self::ALLOWED_PER_PAGE, true)) {
            $this->perPage = 25;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, self::ALLOWED_PER_PAGE, true)) {
            $this->perPage = 25;
        }

        $this->resetPage();
    }

    public function sort(string $column): void
    {
        $config = $this->resolveConfig();
        $columns = $this->columns($config);

        if (! isset($columns[$column]) || ! $columns[$column]['sortable']) {
            return;
        }

        $activeSortColumn = $this->resolveSortColumn($config, $columns);
        $activeSortDirection = $this->resolveSortDirection($config, $columns);

        if ($activeSortColumn === $column) {
            $this->sortDirection = $activeSortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortDirection = 'asc';
        }

        $this->sortBy = $column;
        $this->resetPage();
    }

    public function render(): ViewContract
    {
        $config = $this->resolveConfig();
        $this->authorizeViewAny($config);

        $columns = $this->columns($config);
        $activeSortBy = $this->resolveSortColumn($config, $columns);
        $activeSortDirection = $this->resolveSortDirection($config, $columns);
        $perPage = in_array($this->perPage, self::ALLOWED_PER_PAGE, true) ? $this->perPage : 25;

        $modelClass = $config->CLASS;

        /** @var Builder $query */
        $query = $config->indexQuery($modelClass::query());

        $trimmedSearch = trim($this->search);
        $unfilteredTotal = null;
        if ($trimmedSearch !== '') {
            $unfilteredTotal = $query->toBase()->getCountForPagination();
            $escapedSearch = $this->escapeLike($trimmedSearch);
            $query = $config->applyIndexSearch($query, $trimmedSearch, $escapedSearch);
        }

        if ($activeSortBy !== '') {
            $query = $config->applyIndexSort($query, $activeSortBy, $activeSortDirection);
        }

        $keyName = $query->getModel()->getKeyName();

        // Without a unique last column, records with equal values can repeat or go missing across pages.
        if ($activeSortBy !== $keyName) {
            $query->orderBy($query->getModel()->getQualifiedKeyName());
        }

        $models = $query->paginate($perPage);

        $modelsName = (string) $config->modelsname();
        $hasForm = View::exists("admin.{$modelsName}._form");
        $rowView = View::exists("admin.{$modelsName}._index_row")
            ? "admin.{$modelsName}._index_row"
            : null;
        $filtersView = View::exists("admin.{$modelsName}._index_filters")
            ? "admin.{$modelsName}._index_filters"
            : null;

        // A custom row renders its own cells, so its header cannot get an extra column.
        if ($rowView !== null) {
            $columns = $config->getLivewireIndexColumns();
        }

        foreach ($columns as $columnKey => $meta) {
            $safeColumnName = str_replace('.', '_', $columnKey);
            $conventionCellView = "admin.{$modelsName}._cell_{$safeColumnName}";

            $columns[$columnKey]['resolved_cell_view'] = $meta['cell_view']
                ?? (View::exists($conventionCellView) ? $conventionCellView : null);
        }

        return view('BlueAdminLivewire::index-table', [
            'config' => $config,
            'models' => $models,
            'unfilteredTotal' => $unfilteredTotal,
            'keyName' => $keyName,
            'columns' => $columns,
            'activeSortBy' => $activeSortBy,
            'activeSortDirection' => $activeSortDirection,
            'hasForm' => $hasForm,
            'rowView' => $rowView,
            'filtersView' => $filtersView,
            'perPageOptions' => self::ALLOWED_PER_PAGE,
        ]);
    }

    /**
     * The key always comes first, also when the config class does not list it.
     *
     * @return array<string, array{label: string, sortable: bool, searchable: bool, cell_view: ?string, align: string}>
     */
    private function columns(BlueAdminModel $config): array
    {
        $keyName = (new $config->CLASS)->getKeyName();
        $columns = $config->getLivewireIndexColumns();

        $keyColumn = ['label' => __('ID'), 'sortable' => true, 'searchable' => false, 'cell_view' => null, 'align' => 'start'];

        return [$keyName => $columns[$keyName] ?? $keyColumn] + $columns;
    }

    private function resolveConfig(): BlueAdminModel
    {
        if (! class_exists($this->configClass) || ! is_subclass_of($this->configClass, BlueAdminModel::class)) {
            throw new InvalidArgumentException('Invalid BlueAdminModel config class.');
        }

        $class = $this->configClass;

        return new $class;
    }

    private function authorizeViewAny(BlueAdminModel $config): void
    {
        if (! $config->usePolicy()) {
            return;
        }

        $class = $config->CLASS;
        $policyPath = base_path('app'.DIRECTORY_SEPARATOR.'Policies'.DIRECTORY_SEPARATOR.class_basename($class).'Policy.php');

        if (Gate::getPolicyFor($class) !== null || file_exists($policyPath)) {
            Gate::authorize('viewAny', $class);

            return;
        }

        $permission = Str::of($class)->afterLast('\\')->snake().'-viewAny';

        if (Permission::where('name', $permission)->exists() && ! auth()->user()?->can($permission)) {
            abort(403, 'You are not allowed to perform this action.');
        }
    }

    /**
     * @param  array<string, array{label: string, sortable: bool, searchable: bool, cell_view: ?string}>  $columns
     */
    private function resolveSortColumn(BlueAdminModel $config, array $columns): string
    {
        if ($this->sortBy !== '' && isset($columns[$this->sortBy]) && $columns[$this->sortBy]['sortable']) {
            return $this->sortBy;
        }

        return $config->getDefaultSortColumn();
    }

    /**
     * @param  array<string, array{label: string, sortable: bool, searchable: bool, cell_view: ?string}>  $columns
     */
    private function resolveSortDirection(BlueAdminModel $config, array $columns): string
    {
        if ($this->sortBy !== '' && isset($columns[$this->sortBy]) && $columns[$this->sortBy]['sortable'] && $this->sortDirection !== '') {
            return strtolower($this->sortDirection) === 'desc' ? 'desc' : 'asc';
        }

        return $config->getDefaultSortDirection();
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
