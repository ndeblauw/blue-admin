<?php

namespace Ndeblauw\BlueAdmin\View\Components\Adminui;

use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Illuminate\View\Component;

class Icon extends Component
{
    public string|HtmlString|null $icon;

    public function __construct(?string $name = null)
    {
        $this->icon = self::for($name);
    }

    /** Returns the name of a Flux icon, or the tag of a Font Awesome icon. */
    public static function for(?string $name): string|HtmlString|null
    {
        if (blank($name)) {
            return null;
        }

        if (str_contains($name, 'fa-')) {
            return new HtmlString('<i class="fal '.e($name).' fa-fw"></i>');
        }

        return Flux::componentExists("icon.{$name}") ? $name : 'question-mark-circle';
    }

    public function render(): View
    {
        return view('BlueAdminUi::icon');
    }
}
