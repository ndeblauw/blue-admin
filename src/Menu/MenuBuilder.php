<?php

namespace Ndeblauw\BlueAdmin\Menu;

use Illuminate\Contracts\Auth\Access\Authorizable;

class MenuBuilder
{
    /**
     * @param array<int, array<string, mixed>> $menu
     * @param string $path
     * @param array<string, mixed> $query
     * @param ?Authorizable $user
     *
     * @return array<int, MenuItem>
     */
    public function build(array $menu, string $path, array $query = [], ?Authorizable $user = null): array
    {
        $menu = $this->visibleEntries($menu, $user);

        return $this->items($menu, $this->findActivePosition($menu, trim($path, '/'), $query));
    }

    /**
     * @param array<int, array<string, mixed>> $menu
     * @param ?Authorizable $user
     *
     * @return array<int, array<string, mixed>>
     */
    private function visibleEntries(array $menu, ?Authorizable $user): array
    {
        $visible = [];

        foreach ($menu as $entry) {
            if (isset($entry['permission']) && ! $user?->can($entry['permission'])) {
                continue;
            }

            if (isset($entry['submenu'])) {
                $entry['submenu'] = $this->visibleEntries($entry['submenu'], $user);

                if (array_filter(array_column($entry['submenu'], 'link')) === []) {
                    continue;
                }
            }

            $visible[] = $entry;
        }

        return $visible;
    }

    /**
     * @param array<int, array<string, mixed>> $menu
     * @param string $activePosition
     * @param string $prefix
     * @param ?string $parentAccent
     *
     * @return array<int, MenuItem>
     */
    private function items(array $menu, string $activePosition, string $prefix = '', ?string $parentAccent = null): array
    {
        $items = [];
        $inheritedAccent = $parentAccent;

        foreach ($menu as $index => $entry) {
            $position = "{$prefix}{$index}";

            if (isset($entry['separator'])) {
                $items[] = new MenuItem('separator');

                continue;
            }

            if (isset($entry['header'])) {
                $items[] = new MenuItem('header', $entry['header']);
                $inheritedAccent = $entry['accent'] ?? $parentAccent;

                continue;
            }

            $accent = $entry['accent'] ?? $inheritedAccent;

            if (isset($entry['submenu'])) {
                $children = $this->items($entry['submenu'], $activePosition, "{$position}.", $accent);
                $isActive = in_array(true, array_column($children, 'active'), true);

                $items[] = new MenuItem('group', $entry['title'] ?? '', null, $entry['icon'] ?? null, $isActive, $children, $accent);

                continue;
            }

            $items[] = new MenuItem(
                'link',
                $entry['title'] ?? '',
                $this->url($entry['link'] ?? ''),
                $entry['icon'] ?? null,
                $position === $activePosition,
                accent: $accent,
            );
        }

        return $items;
    }

    /**
     * @param array<int, array<string, mixed>> $menu
     * @param string $path
     * @param array<string, mixed> $query
     */
    private function findActivePosition(array $menu, string $path, array $query): string
    {
        $activePosition = '';
        $bestScore = [0, 0];

        foreach ($this->linksByPosition($menu) as $position => $link) {
            $score = $this->matchScore($link, $path, $query);

            if ($score > $bestScore) {
                $activePosition = (string) $position;
                $bestScore = $score;
            }
        }

        return $activePosition;
    }

    /**
     * @param array<int, array<string, mixed>> $menu
     * @param string $prefix
     *
     * @return array<string, string>
     */
    private function linksByPosition(array $menu, string $prefix = ''): array
    {
        $links = [];

        foreach ($menu as $index => $entry) {
            if (isset($entry['submenu'])) {
                $links += $this->linksByPosition($entry['submenu'], "{$prefix}{$index}.");

                continue;
            }

            if (isset($entry['link'])) {
                $links["{$prefix}{$index}"] = $entry['link'];
            }
        }

        return $links;
    }

    /**
     * @param string $link
     * @param string $path
     * @param array<string, mixed> $query
     *
     * @return array{int, int} The length of the matching path and the number of matching parameters, zeros without a match.
     */
    private function matchScore(string $link, string $path, array $query): array
    {
        if ($this->isExternal($link)) {
            return [0, 0];
        }

        [$linkPath, $linkQuery] = array_pad(explode('?', $link, 2), 2, '');
        $linkPath = trim($linkPath, '/');
        parse_str($linkQuery, $parameters);

        $isSectionLink = str_contains($linkPath, '/');
        $matchesPath = $path === $linkPath || ($isSectionLink && str_starts_with($path, "{$linkPath}/"));

        if (! $matchesPath) {
            return [0, 0];
        }

        foreach ($parameters as $name => $value) {
            if (($query[$name] ?? null) !== $value) {
                return [0, 0];
            }
        }

        return [strlen($linkPath), count($parameters)];
    }

    private function url(string $link): string
    {
        return $this->isExternal($link) ? $link : '/'.trim($link, '/');
    }

    private function isExternal(string $link): bool
    {
        return str_starts_with($link, 'http://') || str_starts_with($link, 'https://');
    }
}
