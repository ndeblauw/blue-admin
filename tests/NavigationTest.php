<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Ndeblauw\BlueAdmin\Menu\MenuItem;
use Ndeblauw\BlueAdmin\Menu\Navigation;

class NavigationTest extends TestCase
{
    public function test_a_sidebar_without_second_bar_keeps_the_menu_as_it_is(): void
    {
        $menu = [$this->link('Dashboard'), new MenuItem('header', 'Content'), $this->shop(active: true)];

        $navigation = Navigation::for($menu, 'sidebar', false);

        $this->assertSame($menu, $navigation->primary);
        $this->assertSame([], $navigation->secondary);
    }

    public function test_a_sidebar_with_second_bar_links_groups_to_their_first_page(): void
    {
        $header = new MenuItem('header', 'Content');

        $navigation = Navigation::for([$header, $this->shop(active: true)], 'sidebar', true);

        $this->assertEquals([$header, new MenuItem('link', 'Shop', '/orders', 'shopping-cart', true)], $navigation->primary);
    }

    public function test_the_second_bar_holds_the_pages_of_the_active_group(): void
    {
        $people = new MenuItem('group', 'People', items: [$this->link('Users')]);

        foreach (['sidebar', 'header'] as $position) {
            $navigation = Navigation::for([$people, $this->shop(active: true)], $position, true);

            $this->assertEquals($this->shop(active: true)->items, $navigation->secondary);
        }
    }

    public function test_a_header_turns_sections_into_groups(): void
    {
        $navigation = Navigation::for([
            $this->link('Dashboard'),
            new MenuItem('header', 'Content'),
            $this->link('Pages'),
            new MenuItem('separator'),
            $this->link('News', active: true),
            new MenuItem('header', 'System'),
            $this->link('Users'),
        ], 'header', false);

        $this->assertEquals([
            $this->link('Dashboard'),
            new MenuItem('group', 'Content', active: true, items: [
                $this->link('Pages'),
                new MenuItem('separator'),
                $this->link('News', active: true),
            ]),
            new MenuItem('group', 'System', items: [$this->link('Users')]),
        ], $navigation->primary);
        $this->assertSame([], $navigation->secondary);
    }

    public function test_a_group_inside_a_section_is_flattened(): void
    {
        $navigation = Navigation::for([new MenuItem('header', 'Content'), $this->shop(active: true)], 'header', false);

        $this->assertEquals([
            new MenuItem('group', 'Content', active: true, items: [
                new MenuItem('header', 'Shop'),
                ...$this->shop(active: true)->items,
            ]),
        ], $navigation->primary);
    }

    public function test_there_is_no_second_bar_without_an_active_group(): void
    {
        $menu = [$this->link('Dashboard', active: true), $this->shop(active: false)];

        $this->assertSame([], Navigation::for($menu, 'sidebar', true)->secondary);
        $this->assertSame([], Navigation::for($menu, 'header', true)->secondary);
        $this->assertSame([], Navigation::for([], 'header', true)->secondary);
    }

    public function test_a_section_without_links_is_dropped_in_a_header(): void
    {
        $navigation = Navigation::for([new MenuItem('header', 'Empty'), new MenuItem('separator')], 'header', false);

        $this->assertSame([], $navigation->primary);
    }

    public function test_separators_between_top_level_items_are_dropped_in_a_header(): void
    {
        $navigation = Navigation::for([$this->link('One'), new MenuItem('separator'), $this->link('Two')], 'header', false);

        $this->assertSame(['One', 'Two'], array_column($navigation->primary, 'title'));
    }

    private function link(string $title, bool $active = false): MenuItem
    {
        return new MenuItem('link', $title, '/'.strtolower($title), null, $active);
    }

    private function shop(bool $active): MenuItem
    {
        return new MenuItem('group', 'Shop', null, 'shopping-cart', $active, [
            $this->link('Orders', $active),
            $this->link('Products'),
        ]);
    }
}
