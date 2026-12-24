<?php

namespace Ndeblauw\BlueAdmin\Support;

use BackedEnum;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Ndeblauw\BlueAdmin\Models\BlueAdminModel;
use Stringable;
use UnitEnum;

class DisplayValue
{
    /** Markup that a model returns as Htmlable stays markup, Blade escapes everything else. */
    public static function for(mixed $value): string|Htmlable
    {
        return match (true) {
            $value instanceof Htmlable => $value,
            is_bool($value) => $value ? __('Yes') : __('No'),
            $value instanceof BackedEnum => (string) $value->value,
            $value instanceof UnitEnum => $value->name,
            is_array($value), is_object($value) && ! $value instanceof Stringable => (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => (string) $value,
        };
    }

    public static function title(BlueAdminModel $config, Model $model): string|Htmlable
    {
        return self::for(data_get($model, $config->titleField()) ?? data_get($model, 'name') ?? $model->getKey());
    }
}
