<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use Ndeblauw\BlueAdmin\Menu\MenuBuilder;
use Ndeblauw\BlueAdmin\Menu\MenuItem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

class MenuBuilderTest extends TestCase
{
    public function test_it_builds_headers_links_groups_and_separators(): void
    {
        $items = (new MenuBuilder)->build([
            ['title' => 'Dashboard', 'link' => 'admin/', 'icon' => 'home', 'color' => 'blue'],
            ['header' => 'Content'],
            ['separator' => true],
            ['title' => 'Shop', 'icon' => 'shopping-cart', 'submenu' => [
                ['title' => 'Orders', 'link' => '/admin/orders'],
                ['title' => 'Help', 'link' => 'https://example.com/help'],
            ]],
        ], 'admin');

        $this->assertEquals([
            new MenuItem('link', 'Dashboard', '/admin', 'home', true),
            new MenuItem('header', 'Content'),
            new MenuItem('separator'),
            new MenuItem('group', 'Shop', null, 'shopping-cart', false, [
                new MenuItem('link', 'Orders', '/admin/orders'),
                new MenuItem('link', 'Help', 'https://example.com/help'),
            ]),
        ], $items);
    }

    #[TestWith(['admin/fundings'])]
    #[TestWith(['admin/fundings/12'])]
    #[TestWith(['admin/fundings/12/edit'])]
    #[TestWith(['admin/fundings/create'])]
    public function test_a_resource_page_activates_its_menu_link(string $path): void
    {
        $this->assertSame('admin/fundings', $this->activeLink(['admin', 'admin/fundings', 'admin/areas'], $path));
    }

    #[DataProvider('dashboardLinks')]
    public function test_the_dashboard_is_only_active_on_its_own_page(string $link): void
    {
        $this->assertSame($link, $this->activeLink([$link], 'admin'));
        $this->assertNull($this->activeLink([$link], 'admin/unknown'));
    }

    /** @return array<int, array{string}> */
    public static function dashboardLinks(): array
    {
        return [['admin'], ['admin/']];
    }

    public function test_similar_links_do_not_match_each_other(): void
    {
        $this->assertNull($this->activeLink(['admin/funding'], 'admin/fundings'));
    }

    public function test_the_most_specific_link_wins(): void
    {
        $this->assertSame('admin/stock/orders', $this->activeLink(['admin/stock', 'admin/stock/orders'], 'admin/stock/orders/3'));
        $this->assertSame('admin/stock/orders', $this->activeLink(['admin/stock/orders', 'admin/stock'], 'admin/stock/orders/3'));
    }

    public function test_a_query_string_link_needs_its_parameters(): void
    {
        $links = ['admin/check', 'admin/check?tab=a'];

        $this->assertSame('admin/check?tab=a', $this->activeLink($links, 'admin/check', ['tab' => 'a', 'page' => '2']));
        $this->assertSame('admin/check', $this->activeLink($links, 'admin/check', ['tab' => 'b']));
        $this->assertNull($this->activeLink(['admin/check?tab=a'], 'admin/check', ['tab' => ['a']]));
    }

    public function test_a_link_that_is_listed_twice_is_active_once(): void
    {
        $items = (new MenuBuilder)->build([
            ['title' => 'First', 'link' => 'admin/orders'],
            ['title' => 'Second', 'link' => 'admin/orders'],
        ], 'admin/orders');

        $this->assertSame([true, false], array_column($items, 'active'));
    }

    public function test_a_group_is_active_when_a_child_is(): void
    {
        $items = (new MenuBuilder)->build([
            ['title' => 'Shop', 'submenu' => [['title' => 'Orders', 'link' => 'admin/orders']]],
            ['title' => 'People', 'submenu' => [['title' => 'Users', 'link' => 'admin/users']]],
        ], 'admin/users/4');

        $this->assertFalse($items[0]->active);
        $this->assertTrue($items[1]->active);
        $this->assertTrue($items[1]->items[0]->active);
    }

    public function test_items_without_permission_are_hidden_also_in_submenus(): void
    {
        Gate::define('see orders', fn (): bool => true);
        Gate::define('see users', fn (): bool => false);

        $items = (new MenuBuilder)->build([
            ['title' => 'Users', 'link' => 'admin/users', 'permission' => 'see users'],
            ['title' => 'Shop', 'submenu' => [
                ['title' => 'Orders', 'link' => 'admin/orders', 'permission' => 'see orders'],
                ['title' => 'Users', 'link' => 'admin/users', 'permission' => 'see users'],
            ]],
            ['title' => 'Empty', 'submenu' => [
                ['title' => 'Users', 'link' => 'admin/users', 'permission' => 'see users'],
            ]],
        ], 'admin/users', [], new User);

        $this->assertSame(['Shop'], array_column($items, 'title'));
        $this->assertSame(['Orders'], array_column($items[0]->items, 'title'));
        $this->assertFalse($items[0]->active);
    }

    public function test_an_unknown_permission_hides_the_item(): void
    {
        $menu = [['title' => 'Users', 'link' => 'admin/users', 'permission' => 'does not exist']];

        $this->assertSame([], (new MenuBuilder)->build($menu, 'admin', [], new User));
    }

    public function test_items_with_a_permission_are_hidden_for_guests(): void
    {
        $menu = [['title' => 'Users', 'link' => 'admin/users', 'permission' => 'see users']];

        $this->assertSame([], (new MenuBuilder)->build($menu, 'admin'));
    }

    /** @return array<string, array{string, ?string}> */
    public static function accents(): array
    {
        return [
            'own accent' => ['admin/a', 'red'],
            'no accent' => ['admin/b', null],
            'from the group' => ['admin/c', 'sky'],
            'own accent in a group' => ['admin/d', 'pink'],
            'from the header' => ['admin/e', 'lime'],
            'group below a header' => ['admin/f', 'lime'],
            'header in a group' => ['admin/g', 'teal'],
            'next header without accent' => ['admin/h', null],
            'a color key from 1.x' => ['admin/i', null],
        ];
    }

    #[DataProvider('accents')]
    public function test_a_page_takes_the_nearest_accent_above_it(string $path, ?string $accent): void
    {
        $items = (new MenuBuilder)->build([
            ['title' => 'A', 'link' => 'admin/a', 'accent' => 'red'],
            ['title' => 'B', 'link' => 'admin/b'],
            ['title' => 'Group', 'accent' => 'sky', 'submenu' => [
                ['title' => 'C', 'link' => 'admin/c'],
                ['title' => 'D', 'link' => 'admin/d', 'accent' => 'pink'],
            ]],
            ['header' => 'Section', 'accent' => 'lime'],
            ['title' => 'E', 'link' => 'admin/e'],
            ['title' => 'Subgroup', 'submenu' => [
                ['title' => 'F', 'link' => 'admin/f'],
                ['header' => 'Part', 'accent' => 'teal'],
                ['title' => 'G', 'link' => 'admin/g'],
            ]],
            ['header' => 'Other'],
            ['title' => 'H', 'link' => 'admin/h'],
            ['title' => 'I', 'link' => 'admin/i', 'color' => 'blue'],
        ], $path);

        $this->assertSame($accent, MenuItem::activeAccent($items));
    }

    /**
     * @param array<int, string> $links
     * @param string $path
     * @param array<string, mixed> $query
     */
    private function activeLink(array $links, string $path, array $query = []): ?string
    {
        $menu = array_map(fn (string $link): array => ['title' => $link, 'link' => $link], $links);

        foreach ((new MenuBuilder)->build($menu, $path, $query) as $item) {
            if ($item->active) {
                return $item->title;
            }
        }

        return null;
    }
}
