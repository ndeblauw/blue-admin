<?php

namespace Ndeblauw\BlueAdmin\Console;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\LazyCollection;

trait ReadsRichTextRecords
{
    /** @param array<int, string> $columns */
    private function modelWithColumns(array $columns): ?Model
    {
        $class = $this->argument('model');

        if (! is_subclass_of($class, Model::class)) {
            $this->error("`{$class}` is not a model. Use the full class name, such as 'App\\Models\\Post'.");

            return null;
        }

        $model = new $class;
        $missing = array_diff($columns, $model->getConnection()->getSchemaBuilder()->getColumnListing($model->getTable()));

        if ($missing !== []) {
            $this->error('Missing columns: '.implode(', ', $missing).'.');

            return null;
        }

        return $model;
    }

    /** Also the records that a scope hides, such as deleted ones. */
    private function records(Model $model): LazyCollection
    {
        return $model->newQueryWithoutScopes()->lazyById(100, $model->getKeyName());
    }

    /** @param array<int, string> $messages */
    private function report(Model $record, array $messages): void
    {
        foreach ($messages as $message) {
            $this->line("{$record->getKey()}: {$message}");
        }
    }
}
