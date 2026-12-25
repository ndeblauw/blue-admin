<?php

namespace Ndeblauw\BlueAdmin\RichText;

use Closure;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;
use Illuminate\Support\Str;
use League\CommonMark\Util\UrlEncoder;

/**
 * Only writes what markdown can store, so it also cleans the HTML.
 *
 * Text and its marks are first collected as a flat list of runs, because HTML can nest marks in ways that
 * markdown cannot.
 *
 * @phpstan-type Run array{type: 'text'|'break'|'image', text: string, marks: array<string, mixed>}
 */
class HtmlToMarkdown
{
    private const BLOCKS = [
        'address', 'article', 'aside', 'blockquote', 'center', 'dd', 'details', 'div', 'dl', 'dt', 'fieldset', 'figcaption', 'figure', 'footer', 'form',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'li', 'main', 'nav', 'ol', 'p', 'pre', 'section', 'summary', 'table', 'ul',
    ];

    private const IGNORED = ['button', 'head', 'input', 'link', 'meta', 'noscript', 'object', 'script', 'select', 'style', 'svg', 'template', 'textarea', 'title'];

    private const MARKS = [
        'strong' => 'strong', 'b' => 'strong', 'em' => 'em', 'i' => 'em',
        's' => 'strike', 'del' => 'strike', 'strike' => 'strike', 'code' => 'code',
    ];

    private const DELIMITERS = ['strong' => '**', 'em' => '*', 'strike' => '~~'];

    /** @var ?Closure(Element): ?string */
    private ?Closure $mediaUuid = null;

    public function __construct(private MarkdownToHtml $markdownToHtml) {}

    /** @param ?Closure(Element): ?string $mediaUuid The media library UUID of an image, or null to keep its address. */
    public function convert(?string $html, ?Closure $mediaUuid = null): string
    {
        if (blank($html)) {
            return '';
        }

        $this->mediaUuid = $mediaUuid;
        $document = HTMLDocument::createFromString("<!DOCTYPE html><body>{$html}</body>", LIBXML_NOERROR, 'UTF-8');

        return $this->join($this->blocks($document->body));
    }

    /**
     * @param array<string, mixed> $marks
     * @return array<int, array{type: string, text: string}>
     */
    private function blocks(Node $parent, array $marks = []): array
    {
        $blocks = [];
        $runs = [];

        $flush = function () use (&$blocks, &$runs): void {
            $text = $this->inline($runs);
            $runs = [];

            if ($text !== '') {
                $blocks[] = ['type' => 'paragraph', 'text' => $text];
            }
        };

        foreach ($parent->childNodes as $node) {
            if (! $this->hasBlocks($node)) {
                array_push($runs, ...$this->runs($node, $marks));

                continue;
            }

            $flush();
            array_push($blocks, ...$this->block($node, $marks));
        }

        $flush();

        return $blocks;
    }

    private function hasBlocks(Node $node): bool
    {
        if (! $node instanceof Element || in_array($node->localName, self::IGNORED, true)) {
            return false;
        }

        return in_array($node->localName, self::BLOCKS, true) || $node->querySelector(implode(',', self::BLOCKS)) !== null;
    }

    /**
     * @param array<string, mixed> $marks
     * @return array<int, array{type: string, text: string}>
     */
    private function block(Element $element, array $marks): array
    {
        $name = $element->localName;

        if (preg_match('/^h([1-6])$/', $name, $match) === 1) {
            $text = $this->singleLine($element);

            return $text === '' ? [] : [['type' => 'heading', 'text' => str_repeat('#', (int) $match[1]).' '.preg_replace('/(?<!\\\\)#$/', '\#', $text)]];
        }

        return match ($name) {
            'ul', 'ol' => $this->listBlock($element),
            'table' => $this->table($element),
            'pre' => [$this->codeBlock($element)],
            'hr' => [['type' => 'rule', 'text' => '___']],
            'blockquote' => $this->quote($element),
            'figure' => $this->figure($element, $marks),
            default => $this->blocks($element, $this->marksWith($element, $marks)),
        };
    }

    /** @param array<int, array{type: string, text: string}> $blocks */
    private function join(array $blocks): string
    {
        $previous = null;

        foreach ($blocks as $index => $block) {
            // Two lists of the same kind would become one list, so the second one gets another marker.
            if (in_array($block['type'], ['ul', 'ol'], true) && $block['type'] === $previous) {
                $blocks[$index]['text'] = $block['type'] === 'ul'
                    ? preg_replace('/^-(?=\s|$)/m', '*', $block['text'])
                    : preg_replace('/^(\d+)\./m', '$1)', $block['text']);
                $previous = null;

                continue;
            }

            $previous = $block['type'];
        }

        return implode("\n\n", array_column($blocks, 'text'));
    }

    /** @return array<int, array{type: string, text: string}> */
    private function listBlock(Element $list): array
    {
        /** @var array<int, array<int, array{type: string, text: string}>> $items */
        $items = [];

        foreach ($list->childNodes as $child) {
            if ($child instanceof Element && $child->localName === 'li') {
                $items[] = $this->blocks($child);

                continue;
            }

            if ($this->hasBlocks($child)) {
                $blocks = $this->block($child, []);
            } else {
                $text = $this->inline($this->runs($child, []));
                $blocks = $text === '' ? [] : [['type' => 'paragraph', 'text' => $text]];
            }

            if ($blocks === []) {
                continue;
            }

            // Old editors put a nested list next to the item it belongs to.
            if ($items !== [] && in_array($blocks[0]['type'], ['ul', 'ol'], true)) {
                array_push($items[array_key_last($items)], ...$blocks);

                continue;
            }

            $items[] = $blocks;
        }

        if ($items === []) {
            return [];
        }

        $isNumbered = $list->localName === 'ol';
        $number = $isNumbered ? min(max(0, (int) ($list->getAttribute('start') ?? 1)), 99999999) : 0;
        $isTight = array_all($items, $this->isTight(...));
        $lines = [];

        foreach ($items as $blocks) {
            $marker = $isNumbered ? $number++.'.' : '-';
            $text = $isTight ? implode("\n", array_column($blocks, 'text')) : $this->join($blocks);
            $lines[] = rtrim($marker.' '.$this->indent($text, strlen($marker) + 1));
        }

        return [['type' => $list->localName, 'text' => implode($isTight ? "\n" : "\n\n", $lines)]];
    }

    /**
     * A list without empty lines, which needs items with one paragraph and at most one list that may follow it directly.
     *
     * @param array<int, array{type: string, text: string}> $blocks
     */
    private function isTight(array $blocks): bool
    {
        if (count($blocks) === 0) {
            return true;
        }

        if ($blocks[0]['type'] !== 'paragraph' || count($blocks) > 2) {
            return false;
        }

        return ! isset($blocks[1]) || preg_match('/^(-|1\.) \S/', $blocks[1]['text']) === 1;
    }

    private function indent(string $text, int $width): string
    {
        return preg_replace('/\n(?!\n|$)/', "\n".str_repeat(' ', $width), $text);
    }

    /** @return array<int, array{type: string, text: string}> */
    private function quote(Element $element): array
    {
        $text = $this->join($this->blocks($element));

        return $text === '' ? [] : [['type' => 'quote', 'text' => preg_replace('/^(?=(.?))/m', '>$2', preg_replace('/^(?=.)/m', ' ', $text))]];
    }

    /** @return array{type: string, text: string} */
    private function codeBlock(Element $element): array
    {
        foreach ($element->querySelectorAll('br') as $break) {
            $break->replaceWith("\n");
        }

        $code = preg_replace('/\n$/', '', str_replace("\r\n", "\n", $element->textContent));
        $language = Str::match('/(?:^|\s)language-([\w+#.-]+)/', (string) $element->querySelector('code')?->getAttribute('class'));

        return ['type' => 'code', 'text' => $this->fence($code, 3).$language."\n".($code === '' ? '' : $code."\n").$this->fence($code, 3)];
    }

    /** Backticks that do not occur in the code itself. */
    private function fence(string $code, int $minimum): string
    {
        preg_match_all('/`+/', $code, $matches);

        return str_repeat('`', max($minimum, ...array_map(fn (string $ticks): int => strlen($ticks) + 1, $matches[0]), ...[0]));
    }

    /**
     * @param array<string, mixed> $marks
     * @return array<int, array{type: string, text: string}>
     */
    private function figure(Element $figure, array $marks): array
    {
        $images = iterator_to_array($figure->querySelectorAll('img'), false);

        if ($images === [] || $this->hasMoreThanImages($figure)) {
            return $this->blocks($figure, $marks);
        }

        $caption = trim(preg_replace('/\s+/u', ' ', (string) $figure->querySelector('figcaption')?->textContent));
        $blocks = [];

        foreach ($images as $index => $image) {
            $link = $image->closest('a');
            $imageMarks = $link !== null ? $this->marksWith($link, []) : $marks;
            $run = $this->image($image, $imageMarks, $index === array_key_last($images) ? $caption : '');

            if ($run !== null) {
                $blocks[] = ['type' => 'paragraph', 'text' => $this->inline([$run])];
            }
        }

        return $blocks;
    }

    /** The title of an image can only hold the plain text of a caption. */
    private function hasMoreThanImages(Element $figure): bool
    {
        if ($figure->querySelector('table, iframe, video, audio, oembed, embed, figcaption a[href], figcaption img') !== null) {
            return true;
        }

        $caption = (string) $figure->querySelector('figcaption')?->textContent;

        return $this->withoutSpace($figure->textContent) !== $this->withoutSpace($caption);
    }

    private function withoutSpace(string $text): string
    {
        return preg_replace('/[\s\x{a0}]+/u', '', $text);
    }

    /** @return array<int, array{type: string, text: string}> */
    private function table(Element $table): array
    {
        $rows = [];
        $before = [];

        foreach ($table->querySelectorAll('caption') as $caption) {
            if ($caption->closest('table') === $table) {
                array_push($before, ...$this->blocks($caption));
            }
        }

        foreach ($table->querySelectorAll('tr') as $row) {
            if ($row->closest('table') !== $table) {
                continue;
            }

            $index = count($rows);
            $rows[$index] ??= [];
            $column = 0;

            foreach ($this->childElements($row) as $cell) {
                $rows[$index][$column++] = $this->singleLine($cell);

                for ($span = 1; $span < min(100, (int) $cell->getAttribute('colspan')); $span++) {
                    $rows[$index][$column++] = '';
                }
            }
        }

        $rows = $this->withRowspans($table, $rows);
        $width = max(0, ...array_map(count(...), $rows), ...[0]);

        if ($width === 0) {
            return $before;
        }

        $lines = array_map(fn (array $row): string => '| '.implode(' | ', array_pad($row, $width, '')).' |', $rows);

        // Markdown tables always have a header, so the first row is used when there is none.
        array_splice($lines, 1, 0, ['|'.str_repeat(' --- |', $width)]);

        return [...$before, ['type' => 'table', 'text' => implode("\n", $lines)]];
    }

    /**
     * Leaves an empty cell below a cell that spans several rows, so the other cells stay in their column.
     *
     * @param array<int, array<int, string>> $rows
     * @return array<int, array<int, string>>
     */
    private function withRowspans(Element $table, array $rows): array
    {
        $index = 0;

        foreach ($table->querySelectorAll('tr') as $row) {
            if ($row->closest('table') !== $table) {
                continue;
            }

            $column = 0;

            foreach ($this->childElements($row) as $cell) {
                for ($below = 1; $below < min(1000, (int) $cell->getAttribute('rowspan')); $below++) {
                    if (isset($rows[$index + $below])) {
                        array_splice($rows[$index + $below], $column, 0, ['']);
                    }
                }

                $column += max(1, min(100, (int) $cell->getAttribute('colspan')));
            }

            $index++;
        }

        return $rows;
    }

    /** The content of a heading or table cell, which cannot hold line breaks. */
    private function singleLine(Element $element): string
    {
        $runs = array_map(
            fn (array $run): array => $run['type'] === 'break' ? ['type' => 'text', 'text' => ' ', 'marks' => []] : $run,
            $this->runs($element, []),
        );

        return $this->inline($runs, inTable: in_array($element->localName, ['td', 'th'], true));
    }

    /**
     * @param array<string, mixed> $marks
     * @return array<int, Run>
     */
    private function runs(Node $node, array $marks): array
    {
        if ($node instanceof Text) {
            return [['type' => 'text', 'text' => $node->data, 'marks' => $marks]];
        }

        if (! $node instanceof Element || in_array($node->localName, self::IGNORED, true)) {
            return [];
        }

        if ($node->localName === 'br') {
            return [['type' => 'break', 'text' => '', 'marks' => $marks]];
        }

        if ($node->localName === 'img') {
            return array_filter([$this->image($node, $marks)]);
        }

        if (in_array($node->localName, ['iframe', 'video', 'audio', 'oembed', 'embed'], true)) {
            return $this->embed($node, $marks);
        }

        $runs = [];
        $marks = $this->marksWith($node, $marks);

        foreach ($node->childNodes as $child) {
            array_push($runs, ...$this->runs($child, $marks));
        }

        // Only used where blocks have to fit on one line, such as paragraphs in a table cell.
        if (in_array($node->localName, [...self::BLOCKS, 'tr', 'td', 'th'], true)) {
            $space = ['type' => 'text', 'text' => ' ', 'marks' => []];

            return [$space, ...$runs, $space];
        }

        return $runs;
    }

    /**
     * Markdown has no embedded frames or video, so a link keeps the address.
     *
     * @param array<string, mixed> $marks
     * @return array<int, Run>
     */
    private function embed(Element $element, array $marks): array
    {
        $address = $element->getAttribute('src') ?? $element->getAttribute('url') ?? $element->querySelector('source')?->getAttribute('src');
        $url = $this->safeUrl((string) $address);

        return $url === null ? [] : [['type' => 'text', 'text' => $url, 'marks' => ['link' => [$url, '']] + $marks]];
    }

    /**
     * @param array<string, mixed> $marks
     * @return array<string, mixed>
     */
    private function marksWith(Element $element, array $marks): array
    {
        if ($element->localName === 'a') {
            $url = $this->safeUrl((string) $element->getAttribute('href'));

            return $url === null ? $marks : ['link' => [$url, (string) $element->getAttribute('title')]] + $marks;
        }

        $mark = self::MARKS[$element->localName] ?? null;

        return $mark === null ? $marks : $marks + [$mark => true];
    }

    /**
     * @param array<string, mixed> $marks
     * @return ?Run
     */
    private function image(Element $image, array $marks, string $caption = ''): ?array
    {
        $uuid = $this->mediaUuid === null ? null : ($this->mediaUuid)($image);
        $url = $uuid === null ? $this->safeUrl((string) $image->getAttribute('src')) : "media:{$uuid}";

        if ($url === null) {
            return null;
        }

        $alt = $this->escape(trim(preg_replace('/\s+/u', ' ', (string) $image->getAttribute('alt'))));
        $title = $caption === '' ? (string) $image->getAttribute('title') : $caption;

        return [
            'type' => 'image',
            'text' => "![{$alt}]({$this->destination($url, $title)})",
            'marks' => array_intersect_key($marks, ['link' => true]),
        ];
    }

    private function safeUrl(string $url): ?string
    {
        $url = preg_replace('/[\x00-\x1f\x7f]+/', '', trim($url));

        if ($url === '') {
            return null;
        }

        if (preg_match('/^\s*([a-z][a-z0-9+.-]*):/i', $url, $match) === 1) {
            return in_array(strtolower($match[1]), ['http', 'https', 'mailto', 'tel', 'ftp'], true) ? $url : null;
        }

        return $url;
    }

    private function destination(string $url, string $title): string
    {
        $url = UrlEncoder::unescapeAndEncode($url);
        $url = preg_match('/[()]/', $url) === 1 ? "<{$url}>" : $url;
        $title = trim(preg_replace('/\s+/u', ' ', $title));

        return $this->escapeEntities($url).($title === '' ? '' : ' "'.$this->escapeEntities(addcslashes($title, '\\"')).'"');
    }

    /** @param array<int, Run> $runs */
    private function inline(array $runs, bool $inTable = false): string
    {
        $runs = $this->withoutExtraSpace($runs);

        if ($runs === []) {
            return '';
        }

        $expected = $this->plainText($runs);

        // Markdown cannot write every combination of marks next to each other. Text matters more than marks,
        // so marks are left out when they would change the text.
        foreach ([[], ['em'], ['em', 'strike', 'strong']] as $dropped) {
            $markdown = $this->write($this->withoutExtraSpace($this->withoutMarks($runs, $dropped)), ['link', 'strong', 'em', 'strike'], $inTable);
            $markdown = implode("\n", array_map($this->escapeLineStart(...), explode("\n", $markdown)));

            if (! array_any($runs, fn (array $run): bool => array_intersect_key($run['marks'], self::DELIMITERS) !== [])) {
                return $markdown;
            }

            $source = $inTable ? str_replace('\\|', '|', $markdown) : $markdown;

            if ($this->textOf($this->markdownToHtml->convert($source)) === $expected) {
                return $markdown;
            }
        }

        return $markdown;
    }

    /** @param array<int, Run> $runs */
    private function plainText(array $runs): string
    {
        $text = implode('', array_map(fn (array $run): string => $run['type'] === 'text' ? $run['text'] : '', $runs));

        return $this->withoutSpace($text);
    }

    private function textOf(string $html): string
    {
        $document = HTMLDocument::createFromString("<!DOCTYPE html><body>{$html}</body>", LIBXML_NOERROR, 'UTF-8');
        $document->querySelectorAll('figcaption')->item(0)?->remove();

        return $this->withoutSpace($document->body->textContent);
    }

    /**
     * @param array<int, Run> $runs
     * @param array<int, string> $names
     * @return array<int, Run>
     */
    private function withoutMarks(array $runs, array $names): array
    {
        return array_map(fn (array $run): array => ['marks' => array_diff_key($run['marks'], array_flip($names))] + $run, $runs);
    }

    /**
     * Joins runs with the same marks and collapses space the way a browser does.
     *
     * @param array<int, Run> $runs
     * @return array<int, Run>
     */
    private function withoutExtraSpace(array $runs): array
    {
        $result = [];
        $afterSpace = true;

        foreach ($runs as $run) {
            if ($run['type'] === 'text') {
                $run['text'] = preg_replace('/[ \t\r\n\f]+/', ' ', $run['text']);
                $run['text'] = $afterSpace ? ltrim($run['text'], ' ') : $run['text'];

                if ($run['text'] === '') {
                    continue;
                }

                $afterSpace = str_ends_with($run['text'], ' ');
                $last = array_key_last($result);

                if ($last !== null && $result[$last]['type'] === 'text' && $result[$last]['marks'] == $run['marks']) {
                    $result[$last]['text'] .= $run['text'];

                    continue;
                }
            } else {
                $afterSpace = $run['type'] === 'break';
            }

            $result[] = $run;
        }

        return $this->trimRuns($result);
    }

    /**
     * @param array<int, Run> $runs
     * @return array<int, Run>
     */
    private function trimRuns(array $runs): array
    {
        foreach ([0, -1] as $side) {
            while ($runs !== []) {
                $index = $side === 0 ? 0 : count($runs) - 1;
                $run = $runs[$index];

                if ($run['type'] === 'image') {
                    break;
                }

                $text = $run['type'] === 'break' ? '' : preg_replace($side === 0 ? '/^[\s\x{a0}]+/u' : '/[\s\x{a0}]+$/u', '', $run['text']);

                if ($text !== '') {
                    $runs[$index]['text'] = $text;

                    break;
                }

                array_splice($runs, $index, 1);
            }
        }

        return $runs;
    }

    /**
     * @param array<int, Run> $runs
     * @param array<int, string> $names The marks that can still occur, from the outside in.
     */
    private function write(array $runs, array $names, bool $inTable, string $before = '', string $after = ''): string
    {
        if ($names === []) {
            return implode('', array_map(fn (array $run): string => $this->writeRun($run, $inTable), $runs));
        }

        $name = array_shift($names);
        $groups = [];

        foreach ($runs as $run) {
            $last = array_key_last($groups);
            $mark = $run['marks'][$name] ?? null;

            if ($last !== null && $groups[$last]['mark'] === $mark) {
                $groups[$last]['runs'][] = $run;

                continue;
            }

            $groups[] = ['mark' => $mark, 'runs' => [$run]];
        }

        $markdown = '';

        foreach ($groups as $index => $group) {
            $previous = $index === 0 ? $before : $this->edge($groups[$index - 1]['runs'], -1);
            $next = isset($groups[$index + 1]) ? $this->edge($groups[$index + 1]['runs'], 0) : $after;

            if ($group['mark'] === null) {
                $text = $this->write($group['runs'], $names, $inTable, $previous, $next);

                // An exclamation mark in front of a link would turn it into an image.
                $markdown .= $name === 'link' && isset($groups[$index + 1]) ? preg_replace('/!$/', '\!', $text) : $text;

                continue;
            }

            if ($name === 'link') {
                [$url, $title] = $group['mark'];
                $destination = $this->destination($url, $title);
                $markdown .= '['.$this->write($group['runs'], $names, $inTable).']('.($inTable ? str_replace('|', '\|', $destination) : $destination).')';

                continue;
            }

            [$leading, $inner, $trailing] = $this->peel($group['runs'], $previous, $next);
            $delimiter = $inner === [] ? '' : self::DELIMITERS[$name];
            $markdown .= $this->write($leading, $names, $inTable)
                .$delimiter.$this->write($inner, $names, $inTable).$delimiter
                .$this->write($trailing, $names, $inTable);
        }

        return $markdown;
    }

    /**
     * The first or last character of the text, which decides whether a mark may start or end there.
     *
     * @param array<int, Run> $runs
     */
    private function edge(array $runs, int $side): string
    {
        $run = $runs[$side === 0 ? 0 : count($runs) - 1];

        return $run['type'] === 'text' ? mb_substr($run['text'], $side, 1) : '';
    }

    /**
     * Moves what may not be at the edge of a mark outside of it: space, and punctuation that touches a letter.
     *
     * @param array<int, Run> $runs
     * @return array{array<int, Run>, array<int, Run>, array<int, Run>}
     */
    private function peel(array $runs, string $previous, string $next): array
    {
        $outside = [[], []];

        foreach ([[0, $previous], [-1, $next]] as $position => [$side, $neighbour]) {
            $class = preg_match('/[\p{L}\p{N}]/u', $neighbour) === 1 ? '[\s\x{a0}\p{P}\p{S}]+' : '[\s\x{a0}]+';

            while ($runs !== []) {
                $index = $side === 0 ? 0 : count($runs) - 1;
                $run = $runs[$index];

                if ($run['type'] === 'break') {
                    $moved = $run;
                    array_splice($runs, $index, 1);
                } elseif ($run['type'] === 'text' && ! isset($run['marks']['code']) && preg_match($side === 0 ? "/^{$class}/u" : "/{$class}$/u", $run['text'], $match) === 1) {
                    $moved = ['text' => $match[0], 'marks' => array_diff_key($run['marks'], self::DELIMITERS)] + $run;
                    $runs[$index]['text'] = $side === 0 ? substr($run['text'], strlen($match[0])) : substr($run['text'], 0, -strlen($match[0]));

                    if ($runs[$index]['text'] !== '') {
                        $outside[$position][] = $moved;

                        break;
                    }

                    array_splice($runs, $index, 1);
                } else {
                    break;
                }

                $outside[$position][] = $moved;
            }
        }

        return [$outside[0], $runs, array_reverse($outside[1])];
    }

    /** @param Run $run */
    private function writeRun(array $run, bool $inTable): string
    {
        if ($run['type'] === 'image') {
            return $inTable ? str_replace('|', '\|', $run['text']) : $run['text'];
        }

        if ($run['type'] === 'break') {
            return "\\\n";
        }

        if (! isset($run['marks']['code'])) {
            return $this->escape($run['text']);
        }

        $code = $inTable ? str_replace('|', '\|', $run['text']) : $run['text'];
        $fence = $this->fence($code, 1);
        $needsSpace = str_starts_with($code, '`') || str_ends_with($code, '`') || preg_match('/^ .*[^ ].* $/', $code) === 1;

        return $needsSpace ? "{$fence} {$code} {$fence}" : "{$fence}{$code}{$fence}";
    }

    private function escape(string $text): string
    {
        $text = preg_replace('/[\\\\*`\[\]~|]|<(?=[a-z\/!?])|(?<![\p{L}\p{N}])_|_(?![\p{L}\p{N}])/iu', '\\\\$0', $text);

        return $this->escapeEntities($text);
    }

    private function escapeEntities(string $text): string
    {
        return preg_replace('/&(?=#?\w+;)/', '\\&', $text);
    }

    /** Escapes text at the start of a line that would start a heading, list, quote, rule or table. */
    private function escapeLineStart(string $line): string
    {
        $line = preg_replace('/^(?:#{1,6}(?=\s|$)|[-+](?=\s|$)|[-=](?=[-=\s]*$)|>|:(?=-))/', '\\\\$0', $line);

        return preg_replace('/^(\d{1,9})([.)])(?=\s|$)/', '$1\\\\$2', $line);
    }

    /**
     * The property `children` needs PHP 8.5.
     *
     * @return array<int, Element>
     */
    private function childElements(Element $element): array
    {
        return array_values(array_filter(iterator_to_array($element->childNodes, false), fn (Node $node): bool => $node instanceof Element));
    }
}
