<?php

namespace Ndeblauw\BlueAdmin\Traits;

use Dom\Element;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Ndeblauw\BlueAdmin\RichText\HtmlToMarkdown;
use Ndeblauw\BlueAdmin\RichText\MarkdownToHtml;
use Ndeblauw\BlueAdmin\RichText\PendingImages;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Stores the fields in $richText as markdown, with their images in the media collection 'rich-text'.
 * The model also needs `implements HasMedia`.
 */
trait HasRichText
{
    use InteractsWithMedia;

    /** @return array<int, string> */
    public function richTextFields(): array
    {
        return property_exists($this, 'richText') ? $this->richText : [];
    }

    /** HTML that is safe to show on a page. */
    public function richText(string $field): HtmlString
    {
        return new HtmlString(app(MarkdownToHtml::class)->convert(
            $this->storedRichText($field),
            fn (string $uuid): ?string => $this->richTextMedia($uuid)?->getUrl(),
        ));
    }

    /** HTML for the editor, which can also show images that are not attached yet. */
    public function richTextForEditor(string $field): string
    {
        return app(MarkdownToHtml::class)->convert(
            $this->storedRichText($field),
            fn (string $uuid): ?string => $this->richTextMedia($uuid)?->getUrl() ?? $this->pendingImageUrl($uuid),
        );
    }

    /** Converts HTML from the editor. Call syncRichTextMedia() after saving. */
    public function fillRichText(string $field, ?string $html): static
    {
        $markdown = $html === null ? null : app(HtmlToMarkdown::class)->convert($html, function (Element $image): ?string {
            $uuid = strtolower((string) $image->getAttribute('data-media'));
            $isKnown = $this->richTextMedia($uuid) !== null || app(PendingImages::class)->path($uuid) !== null;

            return $isKnown ? $uuid : null;
        });

        return $this->setAttribute($field, $markdown);
    }

    /** Attaches new images and deletes the ones that no field uses anymore. */
    public function syncRichTextMedia(): void
    {
        // A model that was loaded without all fields would seem to use fewer images.
        $model = array_diff($this->richTextFields(), array_keys($this->getAttributes())) === []
            ? $this
            : $this->newQueryWithoutScopes()->findOrFail($this->getKey());

        $text = implode("\n", array_map($model->storedRichText(...), $this->richTextFields()));
        preg_match_all('/\]\(media:([0-9a-f-]{36})/i', $text, $matches);
        $usedUuids = array_unique(array_map(strtolower(...), $matches[1]));
        $pendingImages = app(PendingImages::class);

        $this->unsetRelation('media');

        foreach ($usedUuids as $uuid) {
            $path = $pendingImages->path($uuid);

            if ($path === null || $this->richTextMedia($uuid) !== null) {
                continue;
            }

            $this->addMediaFromDisk($path, $pendingImages->diskName())->withAttributes(['uuid' => $uuid])->toMediaCollection('rich-text');
            $pendingImages->forget($uuid);
        }

        $this->getMedia('rich-text')
            ->reject(fn (Media $media): bool => in_array(strtolower($media->uuid), $usedUuids, true))
            ->each->delete();

        $this->unsetRelation('media');
    }

    /** The stored text itself, because a model can have an accessor that changes it for display. */
    private function storedRichText(string $field): string
    {
        return (string) ($this->getAttributes()[$field] ?? '');
    }

    private function richTextMedia(string $uuid): ?Media
    {
        return $uuid === '' ? null : $this->getMedia('rich-text')->firstWhere('uuid', $uuid);
    }

    private function pendingImageUrl(string $uuid): ?string
    {
        return app(PendingImages::class)->path($uuid) !== null && Route::has('rich-text-images.show')
            ? route('rich-text-images.show', $uuid)
            : null;
    }
}
