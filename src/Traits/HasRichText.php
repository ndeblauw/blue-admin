<?php

namespace Ndeblauw\BlueAdmin\Traits;

use Dom\Element;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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
        $markdown = $html === null ? null : app(HtmlToMarkdown::class)->convert(
            $html,
            fn (Element $image): ?string => $this->uuidOfImage($field, $image),
        );

        return $this->setAttribute($field, $markdown);
    }

    /** Attaches new images and deletes the ones that no field uses anymore. */
    public function syncRichTextMedia(): void
    {
        $this->getConnection()->transaction($this->attachRichTextMedia(...));
        $this->cleanUpRichTextMedia();
    }

    /** Call this in the transaction that saves the record, so a text is never stored without its images. */
    public function attachRichTextMedia(): void
    {
        $pendingImages = app(PendingImages::class);

        // Also without images, so a missing table stops the transaction instead of the clean-up after it.
        $this->load('media');

        foreach ($this->usedRichTextUuids() as $uuid) {
            $path = $pendingImages->path($uuid);

            if ($path === null || $this->richTextMedia($uuid) !== null) {
                continue;
            }

            $this->addMediaFromDisk($path, $pendingImages->diskName())
                ->preservingOriginal()
                ->withAttributes(['uuid' => $uuid])
                ->toMediaCollection('rich-text');
        }

        $this->unsetRelation('media');
    }

    /** Call this after the transaction, because deleted files do not come back when it fails. */
    public function cleanUpRichTextMedia(): void
    {
        $this->getConnection()->transaction(function (): void {
            // Someone else can have saved the record since this model was loaded.
            $stored = $this->newQueryWithoutScopes()->lockForUpdate()->find($this->getKey());

            if ($stored === null) {
                return;
            }

            $usedUuids = $stored->usedRichTextUuids();

            foreach ($stored->getMedia('rich-text') as $media) {
                if (! in_array(strtolower($media->uuid), $usedUuids, true)) {
                    $media->delete();

                    continue;
                }

                app(PendingImages::class)->forget($media->uuid);
            }
        });

        $this->unsetRelation('media');
    }

    /** @return array<int, string> */
    private function usedRichTextUuids(): array
    {
        preg_match_all('/media:([0-9a-f-]{36})/i', implode("\n", array_map($this->storedRichText(...), $this->richTextFields())), $matches);

        return array_values(array_unique(array_map(strtolower(...), $matches[1])));
    }

    /** Null keeps the address of the image, for example for an image of another record. */
    private function uuidOfImage(string $field, Element $image): ?string
    {
        $uuid = strtolower((string) $image->getAttribute('data-media'));

        if (! Str::isUuid($uuid)) {
            return null;
        }

        if ($this->richTextMedia($uuid) !== null || app(PendingImages::class)->path($uuid) !== null) {
            return $uuid;
        }

        // The address of an upload stops working once the image is attached to a record.
        $isUpload = str_contains((string) $image->getAttribute('src'), "rich-text-images/{$uuid}");

        if (! $isUpload && $this->getMediaModel()::query()->where('uuid', $uuid)->exists()) {
            return null;
        }

        throw ValidationException::withMessages([$field => __('An image in this text no longer exists. Remove it, or add it again.')]);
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
