<?php

namespace App\Models {
    use Illuminate\Database\Eloquent\Model;

    class BreadcrumbDemo extends Model
    {
        protected $guarded = [];

        protected $casts = ['tags' => 'array'];

        public $timestamps = false;
    }
}

namespace App\BlueAdmin {
    use App\Models\BreadcrumbDemo as BreadcrumbDemoModel;
    use Ndeblauw\BlueAdmin\Models\BlueAdminModel;

    class BreadcrumbDemo extends BlueAdminModel
    {
        public $CLASS = BreadcrumbDemoModel::class;

        public $title_field = 'name';

        public function __construct()
        {
            $this->title_field = config('breadcrumb-demo.title_field', 'name');
        }
    }
}

namespace Ndeblauw\BlueAdmin\Tests {
    use App\Models\BreadcrumbDemo;
    use Dom\HTMLDocument;
    use Illuminate\Database\Schema\Blueprint;
    use Illuminate\Foundation\Auth\User;
    use Illuminate\Http\Request;
    use Illuminate\Routing\Route as RoutingRoute;
    use Illuminate\Support\Facades\Blade;
    use Illuminate\Support\Facades\File;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Schema;

    class AdminBreadcrumbsTest extends TestCase
    {
        use InteractsWithHtml;

        protected function getEnvironmentSetUp($app): void
        {
            $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('b', 32)));
            $app['config']->set('database.default', 'testing');
            $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:']);
        }

        protected function setUp(): void
        {
            parent::setUp();

            $this->actingAs(new User);

            Schema::create('breadcrumb_demos', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->json('tags')->nullable();
            });
        }

        public function test_breadcrumbs_link_every_level_except_the_last(): void
        {
            $html = $this->breadcrumbs('admin/orders/create');

            $this->assertSame(['/', '/admin', '/admin/orders'], array_map(
                fn ($link): string => $link->getAttribute('href'),
                iterator_to_array($html->querySelectorAll('a')),
            ));
            $this->assertSame(['Admin', 'Orders', 'Create'], array_values(array_filter($this->texts($html, '[data-flux-breadcrumbs-item]'))));
        }

        public function test_a_filter_segment_is_joined_with_the_next_one(): void
        {
            $this->assertContains('Showing only Open', $this->texts($this->breadcrumbs('admin/orders/filter/open'), '[data-flux-breadcrumbs-item]'));
        }

        public function test_breadcrumbs_use_the_title_field_of_the_config_class(): void
        {
            BreadcrumbDemo::create(['name' => '<b>Ada</b> '.str_repeat('x', 60)]);

            $html = $this->breadcrumbs('admin/breadcrumb-demos/1/edit');

            $this->assertContains('<b>Ada</b> '.str_repeat('x', 29).'...', $this->texts($html, 'a'));
        }

        public function test_breadcrumbs_show_the_id_for_a_missing_or_untitled_record(): void
        {
            BreadcrumbDemo::create(['name' => null]);

            foreach (['1', '99'] as $id) {
                $this->assertContains($id, $this->texts($this->breadcrumbs("admin/breadcrumb-demos/{$id}/edit"), 'a'));
            }

            $this->assertContains('5', $this->texts($this->breadcrumbs('5/edit'), 'a'));
            $this->assertContains('7', $this->texts($this->breadcrumbs('admin/unknown-things/7/edit'), 'a'));
        }

        public function test_breadcrumbs_show_the_id_when_the_title_is_not_text(): void
        {
            BreadcrumbDemo::create(['tags' => ['a', 'b']]);
            config()->set('breadcrumb-demo.title_field', 'tags');

            $this->assertContains('1', $this->texts($this->breadcrumbs('admin/breadcrumb-demos/1/edit'), 'a'));
        }

        public function test_guests_and_unknown_urls_do_not_reveal_record_titles(): void
        {
            BreadcrumbDemo::create(['name' => 'Secret name']);

            $this->assertStringNotContainsString('Secret name', $this->breadcrumbs('admin/breadcrumb-demos/1/x', hasRoute: false)->body->textContent);

            auth()->forgetGuards();
            $this->assertStringNotContainsString('Secret name', $this->breadcrumbs('admin/breadcrumb-demos/1/edit')->body->textContent);
        }

        public function test_a_403_page_does_not_reveal_the_record_title(): void
        {
            BreadcrumbDemo::create(['name' => 'Secret name']);
            $views = sys_get_temp_dir().'/blue-admin-error-views';
            File::ensureDirectoryExists("{$views}/errors");
            File::put("{$views}/errors/403.blade.php", '<x-ba-admin-breadcrumbs />');
            config()->set('view.paths', [$views]);
            app('view')->getFinder()->prependLocation($views);
            Route::get('admin/breadcrumb-demos/{id}', fn () => abort(403));

            $this->get('admin/breadcrumb-demos/1')
                ->assertForbidden()
                ->assertSee('data-flux-breadcrumbs', false)
                ->assertDontSee('Secret name');

            File::deleteDirectory($views);
        }

        private function breadcrumbs(string $path, bool $hasRoute = true): HTMLDocument
        {
            $request = Request::create($path);
            $request->setRouteResolver(fn () => $hasRoute ? new RoutingRoute('GET', $path, fn () => '') : null);
            $this->app->instance('request', $request);

            return $this->html(Blade::render('<x-ba-admin-breadcrumbs />'));
        }
    }
}
