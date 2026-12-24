<?php

namespace Ndeblauw\BlueAdmin\View\Components;

trait HandlesMultipleValues
{
    /** @var array<int, mixed> */
    public $values;

    /** @return array<int, string> */
    public function selectedValues(): array
    {
        $values = $this->values;

        // Browsers do not post an empty list. The marker of the generic form tells a cleared list from old input of another form.
        if (! $this->disabled) {
            $values = old($this->name, old('_blueadmin_form') ? [] : $values);
        }

        return $this->filledValues($values);
    }

    public function isSelected(int|string $option): bool
    {
        return in_array((string) $option, $this->selectedValues(), true);
    }

    /**
     * Current values that are not an option are added, because saving would otherwise remove them.
     *
     * @return array<int|string, string>
     */
    public function optionsWithCurrent(): array
    {
        $currentValues = $this->filledValues($this->values);

        return collect($this->options)->all() + array_combine($currentValues, $currentValues);
    }

    private function setValues(array|string|null $values): void
    {
        $this->values = $this->model === null
            ? (array) $values
            : $this->model->{$this->name}->pluck('id')->all();
    }

    /** @return array<int, string> */
    private function filledValues(mixed $values): array
    {
        return array_values(array_map(strval(...), array_filter((array) $values, filled(...))));
    }
}
