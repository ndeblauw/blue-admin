<?php

namespace App\Models {
    use Illuminate\Database\Eloquent\Model;

    class BreadcrumbDemo extends Model
    {
        protected $guarded = [];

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
    }
}

namespace Ndeblauw\BlueAdmin\Tests {
    use App\Models\BreadcrumbDemo;
    use Dom\HTMLDocument;
    use Illuminate\Database\Schema\Blueprint;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Blade;
    use Illuminate\Support\Facades\Schema;

    class AdminBreadcrumbsTest extends TestCase
    {
        use InteractsWithHtml;

        protected function getEnvironmentSetUp($app): void
        {
            $app['config']->set('database.default', 'testing');
            $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:']);
        }

        protected function setUp(): void
        {
            parent::setUp();

            Schema::create('breadcrumb_demos', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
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

        private function breadcrumbs(string $path): HTMLDocument
        {
            $this->app->instance('request', Request::create($path));

            return $this->html(Blade::render('<x-ba-admin-breadcrumbs />'));
        }
    }
}
