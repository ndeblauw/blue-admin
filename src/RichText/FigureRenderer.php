<?php

namespace Ndeblauw\BlueAdmin\RichText;

use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;

/** Shows a paragraph that only holds an image as a figure, with the title of the image as caption. */
class FigureRenderer implements NodeRendererInterface
{
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): ?HtmlElement
    {
        $content = $this->onlyChild($node);
        $image = $content instanceof Link ? $this->onlyChild($content) : $content;

        if (! $image instanceof Image) {
            return null;
        }

        $caption = (string) $image->getTitle();
        $image->setTitle(null);
        $html = $childRenderer->renderNodes([$content]);

        if ($caption !== '') {
            $html .= new HtmlElement('figcaption', [], htmlspecialchars($caption));
        }

        return new HtmlElement('figure', [], $html);
    }

    private function onlyChild(Node $node): ?Node
    {
        return $node->firstChild() === $node->lastChild() ? $node->firstChild() : null;
    }
}
