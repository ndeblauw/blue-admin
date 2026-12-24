<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Dom\Element;
use Dom\HTMLDocument;

trait InteractsWithHtml
{
    protected function html(string $html): HTMLDocument
    {
        return HTMLDocument::createFromString($html, LIBXML_NOERROR);
    }

    /** @return array<int, string> */
    protected function texts(HTMLDocument|Element $html, string $selector): array
    {
        return array_map(
            fn (Element $element): string => trim(preg_replace('/\s+/', ' ', $element->textContent)),
            iterator_to_array($html->querySelectorAll($selector)),
        );
    }
}
