<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Dom\HTMLDocument;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Blade;
use Ndeblauw\BlueAdmin\Menu\MenuItem;

class NavigationViewsTest extends TestCase
{
    use InteractsWithHtml;

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('b', 32)));
    }

    protected function defineRoutes($router): void
    {
        $router->post('logout', fn () => '')->name('logout');
        $router->get('stop-login-as', fn () => '')->name('stoploginas');
    }

    public function test_a_heroicon_name_renders_a_flux_icon(): void
    {
        $this->assertSame(Blade::render('<flux:icon name="home" />'), Blade::render('<x-ba-icon name="home" />'));
    }

    public function test_a_font_awesome_name_renders_an_i_tag(): void
    {
        $icon = $this->html(Blade::render('<x-ba-icon name="fa-user" />'))->querySelector('i');

        $this->assertSame('fal fa-user fa-fw', $icon->className);
    }

    public function test_an_unknown_icon_falls_back(): void
    {
        $fallback = Blade::render('<flux:icon name="question-mark-circle" />');

        $this->assertSame($fallback, Blade::render('<x-ba-icon name="no-such-icon" />'));
        $this->assertSame($fallback, Blade::render('<x-ba-icon name="../secret" />'));
    }

    public function test_the_sidebar_marks_the_active_link_and_opens_only_the_active_group(): void
    {
        $html = $this->partial('sidebar', ['items' => $this->menu(), 'mobileItems' => $this->menu(), 'drawerOnly' => false]);

        $this->assertSame(['Orders'], $this->texts($html, 'ui-disclosure a[data-current]'));
        $this->assertSame('/admin/orders', $html->querySelector('a[data-current]')->getAttribute('href'));
        $this->assertSame(1, $html->querySelectorAll('ui-disclosure[open]')->length);
        $this->assertStringContainsString('Shop', $html->querySelector('ui-disclosure[open]')->textContent);
    }

    public function test_the_sidebar_shows_the_full_menu_on_mobile_when_the_desktop_shows_less(): void
    {
        $html = $this->partial('sidebar', [
            'items' => [new MenuItem('link', 'Shop', '/admin/orders', null, true)],
            'mobileItems' => $this->menu(),
            'drawerOnly' => false,
        ]);

        [$desktop, $mobile] = iterator_to_array($html->querySelectorAll('[data-flux-sidebar-nav]'));

        $this->assertTrue($desktop->classList->contains('max-lg:hidden'));
        $this->assertSame(['Shop'], $this->texts($desktop, 'a [data-content]'));
        $this->assertTrue($mobile->classList->contains('lg:hidden'));
        $this->assertContains('Products', $this->texts($mobile, 'a [data-content]'));
    }

    public function test_a_drawer_is_hidden_on_desktop(): void
    {
        $html = $this->partial('sidebar', ['items' => $this->menu(), 'mobileItems' => $this->menu(), 'drawerOnly' => true]);

        $this->assertTrue($html->querySelector('[data-flux-sidebar]')->classList->contains('lg:hidden'));
        $this->assertSame(1, $html->querySelectorAll('[data-flux-sidebar-nav]')->length);
    }

    public function test_the_header_shows_groups_as_dropdowns(): void
    {
        $html = $this->partial('header', ['items' => $this->menu()]);

        $dropdowns = $html->querySelectorAll('[data-flux-navbar] ui-dropdown');

        $this->assertSame(2, $dropdowns->length);
        $this->assertSame(['Orders', 'Products'], $this->texts($dropdowns->item(0), 'a'));
        $this->assertSame(['Orders'], $this->texts($dropdowns->item(0), 'a[data-current]'));
        $this->assertTrue($dropdowns->item(0)->querySelector('button')->hasAttribute('data-current'));
        $this->assertFalse($dropdowns->item(1)->querySelector('button')->hasAttribute('data-current'));
    }

    public function test_a_long_header_menu_scrolls_instead_of_pushing_out_the_user_menu(): void
    {
        $this->actingAs($this->user());

        $html = $this->partial('header', ['items' => $this->menu()]);
        $bar = $html->querySelector('[data-main-bar]')->classList;

        $this->assertTrue($bar->contains('overflow-x-auto'));
        $this->assertTrue($bar->contains('min-w-0'));
        $this->assertTrue($html->querySelector('header > ui-dropdown, header > div > ui-dropdown')->classList->contains('shrink-0'));
    }

    public function test_the_second_bars_list_their_pages(): void
    {
        $items = $this->menu()[2]->items;

        foreach (['second-header', 'second-sidebar'] as $partial) {
            $html = $this->partial($partial, ['items' => $items]);

            $this->assertSame(['Orders', 'Products'], $this->texts($html, '[data-second-bar] a'));
            $this->assertSame(['Orders'], $this->texts($html, '[data-second-bar] a[data-current]'));
        }
    }

    public function test_menu_titles_are_escaped(): void
    {
        $items = [
            new MenuItem('header', '<b>x</b>'),
            new MenuItem('group', '<b>x</b>', null, null, true, [new MenuItem('link', '<b>x</b>', '/x')]),
        ];

        foreach (['sidebar', 'header', 'second-header', 'second-sidebar'] as $partial) {
            $html = $this->partial($partial, [
                'items' => str_starts_with($partial, 'second') ? $items[1]->items : $items,
                'mobileItems' => $items,
                'drawerOnly' => false,
            ]);

            $this->assertNull($html->querySelector('b'), $partial);
            $this->assertStringContainsString('<b>x</b>', $html->body->textContent, $partial);
        }
    }

    public function test_the_user_menu_shows_the_name_and_a_logout_form(): void
    {
        $this->startSession();
        $this->actingAs($this->user());

        foreach (['sidebar', 'header'] as $placement) {
            $html = $this->partial('user-menu', ['placement' => $placement]);
            $form = $html->querySelector('form');

            $this->assertStringContainsString('Ada Lovelace', $html->body->textContent);
            $this->assertSame(route('logout'), $form->getAttribute('action'));
            $this->assertSame('POST', $form->getAttribute('method'));
            $this->assertSame(csrf_token(), $form->querySelector('input[name=_token]')->getAttribute('value'));
            $this->assertNull($html->querySelector('a[href$="stop-login-as"]'));
        }
    }

    public function test_the_user_menu_offers_stop_impersonating(): void
    {
        $this->actingAs($this->user());
        session()->put('loginas', 1);

        $html = $this->partial('user-menu', ['placement' => 'header']);

        $this->assertNotNull($html->querySelector('a[href$="stop-login-as"]'));
    }

    public function test_the_user_menu_is_empty_for_guests(): void
    {
        $this->assertSame('', trim(view('BlueAdminLayouts::partials.user-menu', ['placement' => 'header'])->render()));
    }

    /** @return array<int, MenuItem> */
    private function menu(): array
    {
        return [
            new MenuItem('link', 'Dashboard', '/admin', 'home'),
            new MenuItem('header', 'Content'),
            new MenuItem('group', 'Shop', null, 'fa-shop', true, [
                new MenuItem('link', 'Orders', '/admin/orders', null, true),
                new MenuItem('separator'),
                new MenuItem('link', 'Products', '/admin/products'),
            ]),
            new MenuItem('group', 'People', null, null, false, [
                new MenuItem('link', 'Users', '/admin/users', 'user'),
            ]),
        ];
    }

    private function user(): User
    {
        return (new User)->forceFill(['id' => 1, 'name' => 'Ada Lovelace']);
    }

    /**
     * @param string $name
     * @param array<string, mixed> $data
     */
    private function partial(string $name, array $data): HTMLDocument
    {
        return $this->html(view("BlueAdminLayouts::partials.{$name}", $data + ['inset' => false])->render());
    }
}
