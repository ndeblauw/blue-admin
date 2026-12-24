<?php

namespace Ndeblauw\BlueAdmin\View\Components\Formelements;

use Ndeblauw\BlueAdmin\View\Components\Component;
use Ndeblauw\BlueAdmin\View\Components\HandlesMultipleValues;

class Checkboxes extends Component
{
    use HandlesMultipleValues;

    const TEMPLATE = 'checkboxes';
    public bool $inline;
    public $options;

    public function __construct(
        string $name,
        string $label = null,
        string $comment = null,
        string $id = null,
        bool $required = false,
        bool $disabled = false,
        string $size = null,
        array|string|null $values = null,
        bool $inline = false,

        array $options = null,
        $source = null
    ) {
        parent::__construct($name, $label, null, $id, $comment, $required, $size, null, $disabled);

        $this->setValues($values);

        $this->options = $options ?? $this->getOptionsFromSource($source);
        $this->inline = $inline;
    }
}
