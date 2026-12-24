<?php

namespace Ndeblauw\BlueAdmin\RichText;

use Dom\Element;
use Dom\HTMLDocument;

/** Finds content that a conversion loses. Styling, such as alignment and colours, is not compared. */
class ContentComparison
{
    /** @return array<int, string> */
    public function losses(string $before, string $after): array
    {
        $before = $this->parse($before);
        $after = $this->parse($after);
        $losses = array_filter([$this->textLoss($before, $after)]);

        $selectors = [
            'images' => 'img',
            ...array_combine(
                array_map(fn (int $level): string => "h{$level} headings", range(1, 6)),
                array_map(fn (int $level): string => "h{$level}", range(1, 6)),
            ),
            'bullet lists' => 'ul',
            'numbered lists' => 'ol',
            'list items' => 'li',
            'table rows' => 'tr',
            'embedded media' => 'iframe, video, audio, oembed, embed, object',
        ];

        foreach ($selectors as $name => $selector) {
            $countBefore = $this->count($before, $selector);
            $countAfter = $this->count($after, $selector);

            if ($countAfter < $countBefore) {
                $losses[] = "{$name}: {$countBefore} became {$countAfter}";
            }
        }

        foreach (array_diff($this->addresses($before), $this->addresses($after)) as $address) {
            $losses[] = "link is gone: {$address}";
        }

        return array_values($losses);
    }

    private function parse(string $html): HTMLDocument
    {
        $document = HTMLDocument::createFromString("<!DOCTYPE html><body>{$html}</body>", LIBXML_NOERROR, 'UTF-8');

        foreach ($document->querySelectorAll('script, style') as $element) {
            $element->remove();
        }

        $separate = 'br, p, div, h1, h2, h3, h4, h5, h6, li, ul, ol, blockquote, pre, table, tr, td, th, figure, figcaption, hr, dt, dd';

        foreach (iterator_to_array($document->querySelectorAll($separate), false) as $element) {
            $element->before(' ');
            $element->after(' ');
        }

        return $document;
    }

    /** @return array<int, string> */
    private function addresses(HTMLDocument $document): array
    {
        $links = array_filter(iterator_to_array($document->querySelectorAll('a[href]'), false), $this->hasContent(...));

        return array_values(array_unique(array_map(fn (Element $link): string => rawurldecode(trim($link->getAttribute('href'))), $links)));
    }

    private function textLoss(HTMLDocument $before, HTMLDocument $after): ?string
    {
        $words = $this->words($before);
        $wordsAfter = $this->words($after);

        if ($words === $wordsAfter) {
            return null;
        }

        foreach ($words as $index => $word) {
            if ($word !== ($wordsAfter[$index] ?? null)) {
                return 'text changes at "'.implode(' ', array_slice($words, max(0, $index - 2), 6)).'"';
            }
        }

        return 'text is added at the end';
    }

    /** @return array<int, string> */
    private function words(HTMLDocument $document): array
    {
        return preg_split('/[\s\x{a0}]+/u', $document->body->textContent, flags: PREG_SPLIT_NO_EMPTY);
    }

    private function count(HTMLDocument $document, string $selector): int
    {
        return count(array_filter(iterator_to_array($document->querySelectorAll($selector), false), $this->hasContent(...)));
    }

    /** Empty headings, links and lists are not content. */
    private function hasContent(Element $element): bool
    {
        if (! in_array($element->localName, ['a', 'li', 'ul', 'ol', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
            return true;
        }

        return $element->querySelector('img') !== null || preg_match('/[^\s\x{a0}]/u', $element->textContent) === 1;
    }
}
