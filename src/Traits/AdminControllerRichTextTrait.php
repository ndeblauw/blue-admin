<?php

namespace Ndeblauw\BlueAdmin\Traits;

use Illuminate\Database\Eloquent\Model;

trait AdminControllerRichTextTrait
{
    /**
     * Takes the rich text fields out of the validated data, because the model converts them.
     *
     * @param array<string, mixed> $valid
     * @return array<string, ?string>
     */
    private function richTextPreparations(array &$valid): array
    {
        if (! in_array(HasRichText::class, class_uses_recursive($this->config->CLASS), true)) {
            return [];
        }

        $richText = array_intersect_key($valid, array_flip((new ($this->config->CLASS))->richTextFields()));
        $valid = array_diff_key($valid, $richText);

        return $richText;
    }

    /** @param array<string, ?string> $richText */
    private function fillRichText(Model $model, array $richText): Model
    {
        foreach ($richText as $field => $html) {
            $model->fillRichText($field, $html);
        }

        return $model;
    }

    /** @param array<string, ?string> $richText */
    private function attachRichTextMedia(Model $model, array $richText): void
    {
        if ($richText !== []) {
            $model->attachRichTextMedia();
        }
    }

    /** @param array<string, ?string> $richText */
    private function cleanUpRichTextMedia(Model $model, array $richText): void
    {
        if ($richText !== []) {
            $model->cleanUpRichTextMedia();
        }
    }
}
