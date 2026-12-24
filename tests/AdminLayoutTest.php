<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Dom\HTMLDocument;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

class AdminLayoutTest extends TestCase
{
    use InteractsWithHtml;

    private string $page = '<x-ba-admin-layout>Page content</x-ba-admin-layout>';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs((new User)->forceFill(['id' => 1, 'name' => 'Ada Lovelace']));
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('b', 32)));
        $app['config']->set('app.name', 'Demo');
        $app['config']->set('blue-admin.menu', [
            ['title' => 'Dashboard', 'link' => 'admin', 'icon' => 'home'],
            ['title' => 'Shop', 'submenu' => [
                ['title' => 'Orders', 'link' => 'admin/orders'],
                ['title' => 'Products', 'link' => 'admin/products'],
            ]],
        ]);
    }

    protected function defineRoutes($router): void
    {
        $router->middleware('web')->group(function ($router): void {
            $router->post('logout', fn () => '')->name('logout');
            $router->get('stop-login-as', fn () => '')->name('stoploginas');
            $router->get('admin/{any?}', fn () => Blade::render($this->page))->where('any', '.*');
        });
    }

    /** @return array<string, array{string, bool, bool}> */
    public static function layouts(): array
    {
        $layouts = [];

        foreach (['sidebar', 'header'] as $navigation) {
            foreach ([false, true] as $secondary) {
                foreach ([false, true] as $inset) {
                    $name = $navigation.($secondary ? ' with second bar' : '').($inset ? ' with inset' : '');
                    $layouts[$name] = [$navigation, $secondary, $inset];
                }
            }
        }

        return $layouts;
    }

    #[DataProvider('layouts')]
    public function test_each_layout_shows_its_parts(string $navigation, bool $secondary, bool $inset): void
    {
        config()->set('blue-admin.layout', compact('navigation', 'secondary', 'inset'));

        $html = $this->visit('admin/orders');

        $sidebar = $html->querySelector('[data-layout] > [data-flux-sidebar]');
        $this->assertSame($navigation === 'header', $sidebar->classList->contains('lg:hidden'));
        $this->assertSame($navigation === 'header' ? 1 : 0, $html->querySelectorAll('[data-main-bar]')->length);

        $secondBar = $html->querySelector('[data-second-bar]');
        $this->assertSame($secondary, $secondBar !== null);
        if ($secondBar) {
            $this->assertSame(['Orders', 'Products'], $this->texts($secondBar, 'a'));
            $this->assertSame($navigation === 'header', $html->querySelector('[data-flux-main]')->contains($secondBar));
        }

        $this->assertSame($inset, $html->querySelector('[data-layout] > [data-flux-main]')->hasAttribute('data-flux-main-inset'));

        $drawerMenus = $html->querySelectorAll('[data-flux-sidebar] [data-flux-sidebar-nav]:not(.max-lg\:hidden)');
        $this->assertSame(1, $drawerMenus->length);
        $this->assertSame(['Dashboard', 'Orders', 'Products'], $this->texts($drawerMenus->item(0), 'a [data-content]'));

        $this->assertStringContainsString('Page content', $html->querySelector('[data-flux-main]')->textContent);
        $this->assertSame(1, $html->querySelectorAll('[data-flux-breadcrumbs]')->length);
        $this->assertSame(1, $html->querySelectorAll('form[action$="/logout"]')->length);
        $this->assertNotNull($html->querySelector('header [data-flux-sidebar-toggle]'));
    }

    public function test_elements_that_scripts_add_to_the_body_stay_out_of_the_page_grid(): void
    {
        $grid = $this->visit('admin')->querySelector('[data-flux-main]')->parentElement;

        $this->assertNotSame('BODY', $grid->tagName);
        $this->assertSame('BODY', $grid->parentElement->tagName);
    }

    public function test_an_unknown_navigation_value_falls_back_to_the_sidebar(): void
    {
        config()->set('blue-admin.layout', ['navigation' => 'left']);

        $html = $this->visit('admin');

        $this->assertNull($html->querySelector('[data-main-bar]'));
        $this->assertFalse($html->querySelector('[data-flux-sidebar]')->classList->contains('lg:hidden'));
    }

    #[DataProvider('navigations')]
    public function test_there_is_no_second_bar_for_a_page_outside_a_group(string $navigation): void
    {
        config()->set('blue-admin.layout', ['navigation' => $navigation, 'secondary' => true]);

        foreach (['admin', 'admin/unknown'] as $path) {
            $this->assertNull($this->visit($path)->querySelector('[data-second-bar]'));
        }
    }

    #[DataProvider('navigations')]
    public function test_show_sidebar_false_hides_only_the_second_bar(string $navigation): void
    {
        config()->set('blue-admin.layout', ['navigation' => $navigation, 'secondary' => true]);
        $this->page = '<x-ba-admin-layout :showSidebar="false">Page content</x-ba-admin-layout>';

        $html = $this->visit('admin/orders');

        $this->assertNull($html->querySelector('[data-second-bar]'));
        $this->assertNotNull($html->querySelector('[data-flux-sidebar] a[href="/admin/products"]'));
    }

    /** @return array<int, array{string}> */
    public static function navigations(): array
    {
        return [['sidebar'], ['header']];
    }

    public function test_it_loads_the_configured_assets(): void
    {
        $this->withVite();
        $hotFile = tempnam(sys_get_temp_dir(), 'hot');
        file_put_contents($hotFile, 'http://vite.test');
        Vite::useHotFile($hotFile);

        config()->set('blue-admin.assets', ['resources/css/admin.css']);
        $this->get('admin')->assertSee('http://vite.test/resources/css/admin.css')->assertDontSee('app.css');

        config()->set('blue-admin.assets', []);
        $this->get('admin')->assertDontSee('vite.test');

        unlink($hotFile);
    }

    public function test_it_loads_the_configured_font_awesome_kit_or_none(): void
    {
        config()->set('blue-admin.fontawesomekit_url', 'https://kit.fontawesome.com/demo.js');
        $this->get('admin')->assertSee('https://kit.fontawesome.com/demo.js');

        config()->set('blue-admin.fontawesomekit_url', null);
        $this->get('admin')->assertDontSee('kit.fontawesome.com');
    }

    public function test_it_never_follows_the_dark_mode_of_the_computer(): void
    {
        $this->get('admin')
            ->assertDontSee('flux.appearance', false)
            ->assertDontSee('prefers-color-scheme', false);
    }

    public function test_title_subtitle_and_actions_are_shown(): void
    {
        $this->page = '<x-ba-admin-layout title="Orders & more" subtitle="All of them"><x-slot name="actions">New order</x-slot></x-ba-admin-layout>';

        $html = $this->visit('admin/orders');
        $main = $html->querySelector('[data-flux-main]')->textContent;

        $this->assertSame('Orders & more | Demo', $html->title);
        $this->assertSame(['Orders & more'], $this->texts($html, 'h1'));
        $this->assertStringContainsString('All of them', $main);
        $this->assertStringContainsString('New order', $main);
    }

    public function test_the_title_can_be_hidden(): void
    {
        $this->page = '<x-ba-admin-layout title="Orders" :showTitle="false"></x-ba-admin-layout>';

        $html = $this->visit('admin/orders');

        $this->assertSame('Orders | Demo', $html->title);
        $this->assertSame([], $this->texts($html, 'h1'));
    }

    #[DataProvider('layouts')]
    public function test_the_page_takes_the_accent_of_the_active_menu_item(string $navigation, bool $secondary, bool $inset): void
    {
        config()->set('blue-admin.layout', compact('navigation', 'secondary', 'inset'));
        config()->set('blue-admin.theme.accent', 'lime');
        config()->set('blue-admin.menu.1.accent', 'sky');

        $this->assertStringContainsString('--color-accent:var(--color-sky-600)', $this->layoutClasses('admin/orders/1/edit'));
        $this->assertStringContainsString('--color-accent:var(--color-lime-400)', $this->layoutClasses('admin'));
        $this->assertStringContainsString('--color-accent:var(--color-lime-400)', $this->layoutClasses('admin/unknown'));
    }

    public function test_without_a_theme_the_colours_of_the_app_stay(): void
    {
        $this->assertStringNotContainsString('--color-accent', $this->layoutClasses('admin'));
        $this->assertStringNotContainsString('--color-zinc', $this->visit('admin')->documentElement->className);
    }

    #[TestWith(['slate'])]
    #[TestWith(['gray'])]
    #[TestWith(['neutral'])]
    #[TestWith(['stone'])]
    #[TestWith(['mauve'])]
    #[TestWith(['olive'])]
    #[TestWith(['mist'])]
    #[TestWith(['taupe'])]
    public function test_a_base_replaces_every_shade_of_zinc(string $base): void
    {
        config()->set('blue-admin.theme.base', $base);

        $classes = $this->visit('admin')->documentElement->className;

        foreach ([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950] as $shade) {
            $this->assertStringContainsString("[--color-zinc-{$shade}:var(--color-{$base}-{$shade})]", $classes);
        }
    }

    public function test_views_can_still_push_to_the_header_and_script_stacks(): void
    {
        $this->page = <<<'BLADE'
            <x-ba-admin-layout>
                @push('blueadmin_header')<meta name="pushed">@endpush
                @push('blueadmin_scripts')<script id="pushed"></script>@endpush
            </x-ba-admin-layout>
            BLADE;

        $html = $this->visit('admin');

        $this->assertNotNull($html->querySelector('head > meta[name=pushed]'));
        $this->assertNotNull($html->querySelector('body > script#pushed'));
    }

    public function test_the_impersonation_banner_is_shown(): void
    {
        $this->get('admin')->assertDontSee('You are impersonating');

        $this->withSession(['loginas' => 1])->get('admin')
            ->assertSee('You are impersonating')
            ->assertSee(route('stoploginas'));
    }

    public function test_it_renders_on_an_error_page_without_route_or_user(): void
    {
        auth()->forgetGuards();

        $html = $this->html(Blade::render($this->page));

        $this->assertStringContainsString('Page content', $html->body->textContent);
        $this->assertNull($html->querySelector('form[action$="/logout"]'));
    }

    private function layoutClasses(string $path): string
    {
        return $this->visit($path)->querySelector('[data-layout]')->className;
    }

    private function visit(string $path): HTMLDocument
    {
        return $this->html($this->successful($path)->getContent());
    }

    private function successful(string $path): TestResponse
    {
        return $this->withoutExceptionHandling()->get($path)->assertOk();
    }
}
