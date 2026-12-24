<?php

namespace Ndeblauw\BlueAdmin\RichText;

use Closure;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\Query;

class MarkdownToHtml
{
    /**
     * Returns HTML that is safe to show. Images in the media library have an address such as media:{uuid}.
     *
     * @param ?Closure(string): ?string $mediaUrl The address of a media image, or null to leave the image out.
     */
    public function convert(?string $markdown, ?Closure $mediaUrl = null): string
    {
        $environment = new Environment(['html_input' => 'escape', 'allow_unsafe_links' => false, 'max_nesting_level' => 100]);

        $environment
            ->addExtension(new CommonMarkCoreExtension)
            ->addExtension(new StrikethroughExtension)
            ->addExtension(new TableExtension)
            ->addRenderer(Paragraph::class, new FigureRenderer, 10)
            ->addEventListener(DocumentParsedEvent::class, fn (DocumentParsedEvent $event) => $this->resolveImages($event, $mediaUrl));

        return (new MarkdownConverter($environment))->convert((string) $markdown)->getContent();
    }

    private function resolveImages(DocumentParsedEvent $event, ?Closure $mediaUrl): void
    {
        $images = (new Query)->where(Query::type(Image::class))->findAll($event->getDocument());

        foreach (iterator_to_array($images, false) as $image) {
            if (! str_starts_with($image->getUrl(), 'media:')) {
                continue;
            }

            $uuid = Str::after($image->getUrl(), 'media:');
            $url = $mediaUrl === null ? null : $mediaUrl($uuid);

            if ($url === null) {
                $this->remove($image);

                continue;
            }

            $image->setUrl($url);
            $image->data->set('attributes/data-media', $uuid);
        }
    }

    /** Also removes a link or paragraph that only held this image. */
    private function remove(Node $node): void
    {
        $parent = $node->parent();
        $node->detach();

        if ($parent instanceof Link || $parent instanceof Paragraph) {
            if ($parent->firstChild() === null) {
                $this->remove($parent);
            }
        }
    }
}
