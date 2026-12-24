<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Livewire\Livewire;
use Ndeblauw\BlueAdmin\Http\Controllers\AdminController;
use Ndeblauw\BlueAdmin\Livewire\IndexTable;
use Ndeblauw\BlueAdmin\Models\BlueAdminModel;

class LivewireIndexTableTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('b', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        $app['config']->set('auth.providers.users.model', LivewireTestUser::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->withoutMix();

        Schema::create('livewire_test_users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->boolean('can_view')->default(true);
            $table->timestamps();
        });

        Schema::create('livewire_authors', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('livewire_articles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->nullable();
            $table->string('title');
            $table->string('email')->nullable();
            $table->boolean('is_published')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Gate::policy(LivewireArticle::class, LivewireArticlePolicy::class);

        Route::middleware('web')->group(function (): void {
            Route::post('logout', fn () => null)->name('logout');
            Route::prefix('admin')->name('admin.')->group(function (): void {
                Route::resource('livewirearticles', LivewireArticleController::class);
                Route::resource('livewireauthors', AccessorArticleController::class);
                Route::resource('accessorarticles', AccessorArticleController::class);
            });
        });
    }

    public function test_admin_controller_index_skips_loading_all_models_when_livewire_index_is_enabled(): void
    {
        $viewer = LivewireTestUser::create(['name' => 'Viewer', 'can_view' => true]);

        for ($i = 1; $i <= 30; $i++) {
            LivewireArticle::create([
                'title' => sprintf('Article %02d', $i),
                'email' => "article{$i}@example.org",
            ]);
        }

        DB::enableQueryLog();

        $response = $this->actingAs($viewer)->get(route('admin.livewirearticles.index'));

        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        $response->assertOk();
        $this->assertArrayNotHasKey('models', $response->original->getData());
        $this->assertFalse(
            $queries->contains(fn (string $sql): bool => str_contains($sql, 'from "livewire_articles"') && ! str_contains($sql, 'limit') && ! str_contains($sql, 'count('))
        );

        $component = Livewire::actingAs($viewer)->test(IndexTable::class, [
            'configClass' => LivewireArticleBlueAdminConfig::class,
        ]);

        $this->assertCount(25, $component->viewData('models'));
        $this->assertSame(30, $component->viewData('models')->total());
    }

    public function test_index_table_enforces_view_any_policy_on_controller_and_livewire_component(): void
    {
        $unprivileged = LivewireTestUser::create(['name' => 'Blocked', 'can_view' => false]);

        $this->actingAs($unprivileged)
            ->get(route('admin.livewirearticles.index'))
            ->assertForbidden();

        Livewire::actingAs($unprivileged)
            ->test(IndexTable::class, ['configClass' => LivewireArticleBlueAdminConfig::class])
            ->assertForbidden();
    }

    public function test_index_table_searches_direct_and_relation_columns_with_mysql_safe_wildcard_escaping(): void
    {
        $viewer = LivewireTestUser::create(['name' => 'Viewer', 'can_view' => true]);

        $alice = LivewireAuthor::create(['name' => 'Alice Wonderland']);
        $bob = LivewireAuthor::create(['name' => 'Bob Builder']);

        LivewireArticle::create(['title' => '100% Pure Guide!', 'email' => 'guide@example.org', 'author_id' => $alice->id]);
        LivewireArticle::create(['title' => '1000 Ways to Code', 'email' => 'ways@example.org', 'author_id' => $bob->id]);

        $config = new LivewireArticleBlueAdminConfig;
        $sql = $config->applyIndexSearch(LivewireArticle::query(), 'klapper', 'klapper')->toSql();

        $this->assertStringContainsString("escape '!'", $sql);
        $this->assertStringNotContainsString("escape '\\'", $sql);

        Livewire::actingAs($viewer)
            ->test(IndexTable::class, ['configClass' => LivewireArticleBlueAdminConfig::class])
            ->set('search', '100%')
            ->assertSee('100% Pure Guide!')
            ->assertDontSee('1000 Ways to Code')
            ->set('search', 'Wonderland')
            ->assertSee('100% Pure Guide!')
            ->assertDontSee('1000 Ways to Code');
    }

    public function test_index_table_sorts_whitelisted_columns_and_rejects_invalid_sort_and_per_page_values(): void
    {
        $viewer = LivewireTestUser::create(['name' => 'Viewer', 'can_view' => true]);

        LivewireArticle::create(['title' => 'Alpha Post']);
        LivewireArticle::create(['title' => 'Zeta Post']);

        $component = Livewire::actingAs($viewer)
            ->test(IndexTable::class, ['configClass' => LivewireArticleBlueAdminConfig::class])
            ->set('sortBy', 'title; DROP TABLE livewire_articles')
            ->set('sortDirection', 'invalid')
            ->set('perPage', 999999);

        $items = $component->viewData('models')->items();
        $this->assertSame('Alpha Post', $items[0]->title);
        $this->assertSame('Zeta Post', $items[1]->title);
        $this->assertSame(25, $component->get('perPage'));

        $component->call('sort', 'title');
        $itemsDesc = $component->viewData('models')->items();
        $this->assertSame('Zeta Post', $itemsDesc[0]->title);
        $this->assertSame('Alpha Post', $itemsDesc[1]->title);
    }

    public function test_index_table_supports_custom_index_query_and_escapes_dangerous_html(): void
    {
        $viewer = LivewireTestUser::create(['name' => 'Viewer', 'can_view' => true]);

        LivewireArticle::create(['title' => "Safe <script>alert('xss')</script>", 'is_published' => true]);
        LivewireArticle::create(['title' => 'Hidden Draft', 'is_published' => false]);

        $component = Livewire::actingAs($viewer)
            ->test(IndexTable::class, ['configClass' => PublishedOnlyArticleBlueAdminConfig::class]);

        $html = $component->html();
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString("<script>alert('xss')</script>", $html);
        $this->assertStringNotContainsString('Hidden Draft', $html);
    }

    public function test_a_custom_cell_partial_is_used(): void
    {
        $tempViewDir = sys_get_temp_dir().'/blueadmin_test_views_'.uniqid();
        mkdir($tempViewDir.'/admin/livewirearticles', 0777, true);
        file_put_contents(
            $tempViewDir.'/admin/livewirearticles/_cell_title.blade.php',
            '<span class="custom-title-badge">{{ $model->title }}</span>'
        );
        View::addLocation($tempViewDir);

        try {
            $viewer = LivewireTestUser::create(['name' => 'Viewer', 'can_view' => true]);
            LivewireArticle::create(['title' => 'Flux Rendered Article', 'is_published' => true]);

            Livewire::actingAs($viewer)
                ->test(IndexTable::class, ['configClass' => LivewireArticleBlueAdminConfig::class])
                ->assertSeeHtml('<span class="custom-title-badge">Flux Rendered Article</span>');
        } finally {
            @unlink($tempViewDir.'/admin/livewirearticles/_cell_title.blade.php');
            @rmdir($tempViewDir.'/admin/livewirearticles');
            @rmdir($tempViewDir.'/admin');
            @rmdir($tempViewDir);
        }
    }

    public function test_columns_outside_the_database_are_shown_but_not_sortable_or_searchable(): void
    {
        $author = LivewireAuthor::create(['name' => 'Alice']);
        LivewireArticle::create(['title' => 'Extra', 'author_id' => $author->id, 'meta' => ['ünit' => 'a/b']]);

        $columns = (new AccessorBlueAdminConfig)->getLivewireIndexColumns();
        $flags = array_map(fn (array $column): array => [$column['sortable'], $column['searchable']], $columns);

        $this->assertSame([
            'title' => [true, true],
            'shout' => [false, false],
            'badge' => [false, false],
            'meta' => [true, true],
            'author.name' => [false, true],
            'author.shout' => [false, false],
            'nobody.name' => [false, false],
        ], $flags);

        Livewire::test(IndexTable::class, ['configClass' => AccessorBlueAdminConfig::class])
            ->set('search', 'x')
            ->assertSee('EXTRA!')
            ->assertSee('ALICE!')
            ->assertSee('{"ünit":"a/b"}')
            ->assertSeeHtml('<b>badge</b>')
            ->set('sortBy', 'shout')
            ->assertSee('EXTRA!');
    }

    public function test_an_explicit_sortable_wins(): void
    {
        $quiet = LivewireAuthor::create(['name' => 'Alice']);
        $busy = LivewireAuthor::create(['name' => 'Bob']);
        LivewireArticle::create(['title' => 'One', 'author_id' => $busy->id]);

        $component = Livewire::test(IndexTable::class, ['configClass' => CountingBlueAdminConfig::class])
            ->call('sort', 'articles_count')
            ->call('sort', 'articles_count');

        $this->assertSame([$busy->id, $quiet->id], $component->viewData('models')->pluck('id')->all());
    }

    public function test_records_with_equal_values_appear_once_across_pages(): void
    {
        $lastId = 0;

        foreach (range(1, 30) as $number) {
            $lastId = LivewireArticle::create(['title' => 'Same'])->id;
        }

        $component = Livewire::test(IndexTable::class, ['configClass' => AccessorBlueAdminConfig::class]);
        $firstPage = $component->viewData('models')->pluck('id');
        $secondPage = $component->call('gotoPage', 2)->viewData('models')->pluck('id');

        $this->assertSame(range(1, $lastId), $firstPage->concat($secondPage)->all());
        $this->assertStringContainsString('"livewire_articles"."id" asc', $this->indexSql());
    }

    public function test_every_resource_uses_the_paginated_index(): void
    {
        $this->get(route('admin.accessorarticles.index'))
            ->assertOk()
            ->assertSeeLivewire('ba-index-table')
            ->assertViewMissing('models');
    }

    public function test_a_custom_index_view_still_receives_the_models(): void
    {
        LivewireArticle::create(['title' => 'Custom']);
        View::addLocation(__DIR__.'/views');

        $this->get(route('admin.accessorarticles.index'))
            ->assertOk()
            ->assertViewIs('admin.livewirearticles.index')
            ->assertViewHas('models', fn ($models): bool => $models->count() === 1);
    }

    private function indexSql(): string
    {
        DB::enableQueryLog();
        Livewire::test(IndexTable::class, ['configClass' => AccessorBlueAdminConfig::class]);

        return collect(DB::getQueryLog())->pluck('query')->implode("\n");
    }
}

class AccessorBlueAdminConfig extends BlueAdminModel
{
    public $CLASS = LivewireArticle::class;

    public $name_to_use = 'Articles';

    public $use_ajax_index = true;

    public $index_load = ['author'];

    public $indexTableColumns = ['title', 'shout', 'badge', 'meta', 'author.name', 'author.shout', 'nobody.name'];
}

class CountingBlueAdminConfig extends BlueAdminModel
{
    public $CLASS = LivewireAuthor::class;

    public $name_to_use = 'Authors';

    public $title_field = 'name';

    public $indexTableColumns = [
        'title' => 'Name',
        'articles_count' => ['label' => 'Articles', 'sortable' => true, 'searchable' => false],
    ];

    public function indexQuery(Builder $query): Builder
    {
        return $query->withCount('articles');
    }
}

class AccessorArticleController extends AdminController
{
    public const CONFIG = AccessorBlueAdminConfig::class;
}

class LivewireTestUser extends Authenticatable
{
    protected $table = 'livewire_test_users';

    protected $guarded = [];

    protected $casts = [
        'can_view' => 'boolean',
    ];
}

class LivewireAuthor extends Model
{
    protected $table = 'livewire_authors';

    protected $guarded = [];

    public function getShoutAttribute(): string
    {
        return strtoupper($this->name).'!';
    }

    public function articles(): HasMany
    {
        return $this->hasMany(LivewireArticle::class, 'author_id');
    }
}

class LivewireArticle extends Model
{
    protected $table = 'livewire_articles';

    protected $guarded = [];

    protected $casts = [
        'is_published' => 'boolean',
        'meta' => 'array',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(LivewireAuthor::class, 'author_id');
    }

    public function getShoutAttribute(): string
    {
        return strtoupper($this->title).'!';
    }

    public function getBadgeAttribute(): HtmlString
    {
        return new HtmlString('<b>badge</b>');
    }
}

class LivewireArticlePolicy
{
    public function viewAny(LivewireTestUser $user): bool
    {
        return $user->can_view;
    }
}

class LivewireArticleBlueAdminConfig extends BlueAdminModel
{
    public $CLASS = LivewireArticle::class;

    public $has_policy = true;

    public $name_to_use = 'Articles';

    public bool $use_livewire_index = true;

    public $index_load = ['author'];

    public $indexTableColumns = [
        'title' => 'Title',
        'email' => 'Email',
        'author.name' => 'Author',
        'is_published' => ['label' => 'Published', 'sortable' => true, 'searchable' => false],
    ];
}

class PublishedOnlyArticleBlueAdminConfig extends LivewireArticleBlueAdminConfig
{
    public function indexQuery(Builder $query): Builder
    {
        return parent::indexQuery($query)->where('is_published', true);
    }
}

class LivewireArticleController extends AdminController
{
    public const CONFIG = LivewireArticleBlueAdminConfig::class;
}
