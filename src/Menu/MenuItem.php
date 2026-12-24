<?php

namespace Ndeblauw\BlueAdmin\Menu;

readonly class MenuItem
{
    /**
     * @param string $type One of header, link, group or separator.
     * @param string $title
     * @param ?string $url
     * @param ?string $icon
     * @param bool $active
     * @param array<int, MenuItem> $items
     * @param ?string $accent
     */
    public function __construct(
        public string $type,
        public string $title = '',
        public ?string $url = null,
        public ?string $icon = null,
        public bool $active = false,
        public array $items = [],
        public ?string $accent = null,
    ) {}

    /** @param array<int, MenuItem> $items */
    public static function activeAccent(array $items): ?string
    {
        foreach ($items as $item) {
            if ($item->active) {
                return $item->type === 'group' ? self::activeAccent($item->items) : $item->accent;
            }
        }

        return null;
    }
}
