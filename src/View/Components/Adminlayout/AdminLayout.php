<?php

namespace Ndeblauw\BlueAdmin\View\Components\Adminlayout;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Ndeblauw\BlueAdmin\Menu\MenuBuilder;
use Ndeblauw\BlueAdmin\Menu\MenuItem;
use Ndeblauw\BlueAdmin\Menu\Navigation;

class AdminLayout extends Component
{
    public function __construct(
        public ?string $title = null,
        public ?string $subtitle = null,
        public ?bool $showTitle = true,
        public ?bool $showSidebar = true,
        public bool $showBreadcrumbs = true,
    ) {}

    public function render(): View
    {
        $position = config('blue-admin.layout.navigation') === 'header' ? 'header' : 'sidebar';

        $menu = (new MenuBuilder)->build(
            config('blue-admin.menu', []),
            request()->path(),
            request()->query(),
            auth()->user(),
        );

        $navigation = Navigation::for($menu, $position, (bool) config('blue-admin.layout.secondary', false));

        return view('BlueAdminLayouts::admin', [
            'hasHeader' => $position === 'header',
            'inset' => (bool) config('blue-admin.layout.inset', false),
            'base' => config('blue-admin.theme.base'),
            'accent' => MenuItem::activeAccent($menu) ?? config('blue-admin.theme.accent'),
            'menu' => $menu,
            'mainItems' => $navigation->primary,
            'secondItems' => $this->showSidebar ? $navigation->secondary : [],
        ]);
    }
}
