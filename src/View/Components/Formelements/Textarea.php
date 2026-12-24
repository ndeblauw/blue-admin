<?php

namespace Ndeblauw\BlueAdmin\View\Components\Formelements;

use Illuminate\Database\Eloquent\Model;
use Ndeblauw\BlueAdmin\Traits\HasRichText;
use Ndeblauw\BlueAdmin\View\Components\Component;

class Textarea extends Component
{
    const TEMPLATE = 'textarea';
    public bool $rte;
    public bool $h2h3;
    public int $rows;

    public function __construct(
        string $name,
        ?string $label = null,
        ?string $placeholder = null,
        ?string $comment = null,
        ?string $id = null,
        bool $required = false,
        bool $disabled = false,
        ?string $size = null,
        ?string $value = null,
        int $rows = 6,
        bool $rte = false,
        bool $h2h3 = false
    ) {
        parent::__construct($name, $label, $placeholder, $id, $comment, $required, $size, $value, $disabled);

        $this->rows = $rows;
        $this->rte = $rte;
        $this->h2h3 = $h2h3;
    }

    /** Whether the model converts this field to markdown, so the editor only offers what markdown can store. */
    public function storesMarkdown(): bool
    {
        $model = $this->getBoundTarget();

        return $model instanceof Model
            && in_array(HasRichText::class, class_uses_recursive($model), true)
            && in_array($this->name, $model->richTextFields(), true);
    }

    /** The HTML in the editor. What was submitted before a validation error already is HTML. */
    public function editorValue(): string
    {
        $value = $this->storesMarkdown() && $this->model !== null
            ? $this->model->richTextForEditor($this->name)
            : $this->value;

        return (string) ($this->disabled ? $value : old($this->name, $value));
    }
}
