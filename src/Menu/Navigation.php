<?php

namespace Ndeblauw\BlueAdmin\Menu;

readonly class Navigation
{
    /**
     * @param array<int, MenuItem> $primary
     * @param array<int, MenuItem> $secondary
     */
    public function __construct(
        public array $primary,
        public array $secondary = [],
    ) {}

    /**
     * @param array<int, MenuItem> $items
     * @param string $position Either sidebar or header.
     * @param bool $secondary
     */
    public static function for(array $items, string $position, bool $secondary): self
    {
        if ($position === 'header') {
            $items = self::groupBySection($items);
        }

        if (! $secondary) {
            return new self($items);
        }

        $pagesOfActiveGroup = [];

        foreach ($items as $index => $item) {
            if ($item->type !== 'group') {
                continue;
            }

            if ($item->active) {
                $pagesOfActiveGroup = $item->items;
            }

            $items[$index] = new MenuItem('link', $item->title, self::firstUrl($item), $item->icon, $item->active);
        }

        return new self($items, $pagesOfActiveGroup);
    }

    /**
     * A header bar has no room for section titles, so each section becomes a group.
     *
     * @param array<int, MenuItem> $items
     *
     * @return array<int, MenuItem>
     */
    private static function groupBySection(array $items): array
    {
        $grouped = [];
        $section = null;
        $sectionItems = [];

        foreach ([...$items, new MenuItem('header')] as $item) {
            if ($item->type === 'header') {
                $grouped = [...$grouped, ...self::sectionGroup($section, $sectionItems)];
                $section = $item;
                $sectionItems = [];

                continue;
            }

            if ($section) {
                $sectionItems = [...$sectionItems, ...self::flatten($item)];

                continue;
            }

            if ($item->type !== 'separator') {
                $grouped[] = $item;
            }
        }

        return $grouped;
    }

    /**
     * @param ?MenuItem $section
     * @param array<int, MenuItem> $items
     *
     * @return array<int, MenuItem>
     */
    private static function sectionGroup(?MenuItem $section, array $items): array
    {
        if (! $section || ! in_array('link', array_column($items, 'type'), true)) {
            return [];
        }

        $isActive = in_array(true, array_column($items, 'active'), true);

        return [new MenuItem('group', $section->title, active: $isActive, items: $items)];
    }

    /** @return array<int, MenuItem> */
    private static function flatten(MenuItem $item): array
    {
        if ($item->type !== 'group') {
            return [$item];
        }

        return [new MenuItem('header', $item->title), ...$item->items];
    }

    private static function firstUrl(MenuItem $group): ?string
    {
        foreach ($group->items as $item) {
            if ($item->type === 'link') {
                return $item->url;
            }
        }

        return null;
    }
}
