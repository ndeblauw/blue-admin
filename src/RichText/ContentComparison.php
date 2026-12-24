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
            'links' => 'a[href]',
            'headings' => 'h1, h2, h3, h4, h5, h6',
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

        return array_values($losses);
    }

    private function parse(string $html): HTMLDocument
    {
        $document = HTMLDocument::createFromString("<!DOCTYPE html><body>{$html}</body>", LIBXML_NOERROR, 'UTF-8');

        foreach ($document->querySelectorAll('script, style') as $element) {
            $element->remove();
        }

        return $document;
    }

    private function textLoss(HTMLDocument $before, HTMLDocument $after): ?string
    {
        $words = $this->words($before);
        $textAfter = implode('', $this->words($after));

        if (implode('', $words) === $textAfter) {
            return null;
        }

        $position = 0;

        foreach ($words as $index => $word) {
            if (substr($textAfter, $position, strlen($word)) !== $word) {
                return 'text changes at "'.implode(' ', array_slice($words, max(0, $index - 2), 6)).'"';
            }

            $position += strlen($word);
        }

        return 'text is added at the end';
    }

    /** @return array<int, string> */
    private function words(HTMLDocument $document): array
    {
        return preg_split('/[\s\x{a0}]+/u', $document->body->textContent, flags: PREG_SPLIT_NO_EMPTY);
    }

    /** Empty headings, links and list items are not content. */
    private function count(HTMLDocument $document, string $selector): int
    {
        $elements = iterator_to_array($document->querySelectorAll($selector), false);

        return count(array_filter($elements, function (Element $element): bool {
            if (! in_array($element->localName, ['a', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
                return true;
            }

            return $element->querySelector('img') !== null || preg_match('/[^\s\x{a0}]/u', $element->textContent) === 1;
        }));
    }
}
