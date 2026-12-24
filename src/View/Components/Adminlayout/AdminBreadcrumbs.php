<?php

namespace Ndeblauw\BlueAdmin\View\Components\Adminlayout;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\Component;

class AdminBreadcrumbs extends Component
{
    /** @var array<int, string> */
    private array $segments;

    public function __construct(Request $request)
    {
        $this->segments = $request->segments();
    }

    public function render(): View
    {
        $trail = [];
        $url = '';
        $titlePrefix = '';

        foreach ($this->segments as $index => $segment) {
            if ($segment === 'filter') {
                $titlePrefix = 'Showing only ';

                continue;
            }

            $url .= "/{$segment}";
            $trail[] = ['title' => $titlePrefix.$this->title($segment, $this->segments[$index - 1] ?? ''), 'url' => $url];
            $titlePrefix = '';
        }

        return view('BlueAdminLayout::admin-breadcrumbs', ['trail' => $trail]);
    }

    private function title(string $segment, string $resource): string
    {
        if (! ctype_digit($segment)) {
            return ucfirst($segment);
        }

        $title = $this->recordTitle($segment, Str::studly(Str::singular($resource)));

        return blank($title) ? $segment : Str::limit($title, 40);
    }

    private function recordTitle(string $id, string $name): ?string
    {
        if (class_exists($configClass = "App\\BlueAdmin\\{$name}")) {
            $config = new $configClass;

            return data_get($config->CLASS::find($id), $config->titleField());
        }

        if (class_exists($modelClass = "App\\Models\\{$name}")) {
            return data_get($modelClass::find($id), 'title');
        }

        return null;
    }
}
