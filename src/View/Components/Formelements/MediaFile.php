<?php

namespace Ndeblauw\BlueAdmin\View\Components\Formelements;

use Illuminate\Support\Arr;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Ndeblauw\BlueAdmin\Uploads\PendingFiles;
use Ndeblauw\BlueAdmin\View\Components\Component;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaFile extends Component
{
    const TEMPLATE = 'mediafile';

    public string $accept;

    private bool $hasExpiredFiles = false;

    /** @param array<int, string>|string|null $acceptedFileTypes MIME types or extensions, such as 'image/*' or '.pdf' */
    public function __construct(
        string $name,
        ?string $label = null,
        ?string $comment = null,
        ?string $id = null,
        bool $required = false,
        bool $disabled = false,
        ?string $size = null,
        ?string $value = null,
        public bool $multiple = false,
        public ?int $maxFiles = null,
        array|string|null $acceptedFileTypes = null,
    ) {
        parent::__construct($name, $label, null, $id, $comment, $required, $size, $value, $disabled);

        $this->maxFiles = $multiple ? $maxFiles : 1;
        $this->accept = implode(',', Arr::wrap($acceptedFileTypes));
    }

    /** @return array<int, array{value: string, name: string, size: string, image: ?string}> */
    public function files(): array
    {
        $media = $this->storedMedia();
        $values = array_keys($media);

        // A form posts nothing for an empty field. The marker of the generic form tells that from a first visit.
        if (! $this->disabled) {
            $values = array_filter(Arr::wrap(old($this->name, old('_blueadmin_form') ? [] : $values)), is_string(...));
        }

        $files = array_map(
            fn (string $value): ?array => str_starts_with($value, 'existing_file_') ? ($media[$value] ?? null) : $this->pendingFile($value),
            array_values(array_filter($values, filled(...))),
        );

        return array_values(array_filter($files));
    }

    /** True when a file from an earlier attempt to save is gone. Known after files(). */
    public function hasExpiredFiles(): bool
    {
        return $this->hasExpiredFiles;
    }

    public function hint(): string
    {
        $limit = __('at most :size', ['size' => Number::fileSize(app(PendingFiles::class)->maximumBytes())]);

        if (! $this->multiple) {
            return __('One file, :limit', ['limit' => $limit]);
        }

        return $this->maxFiles === null
            ? __('Several files, :limit each', ['limit' => $limit])
            : __('Up to :count files, :limit each', ['count' => $this->maxFiles, 'limit' => $limit]);
    }

    public function maximumBytes(): int
    {
        return app(PendingFiles::class)->maximumBytes();
    }

    /** @return array<string, array{value: string, name: string, size: string, image: ?string}> */
    private function storedMedia(): array
    {
        if (! is_object($this->model) || ! method_exists($this->model, 'getMedia')) {
            return [];
        }

        return $this->model->getMedia($this->name)->mapWithKeys(fn (Media $media): array => ["existing_file_{$media->id}" => [
            'value' => "existing_file_{$media->id}",
            'name' => $media->file_name,
            'size' => Number::fileSize($media->size),
            'image' => Str::startsWith($media->mime_type, 'image/') ? $media->getUrl() : null,
        ]])->all();
    }

    /** @return ?array{value: string, name: string, size: string, image: null} */
    private function pendingFile(string $value): ?array
    {
        $path = app(PendingFiles::class)->path($value);

        if ($path === null) {
            $this->hasExpiredFiles = true;

            return null;
        }

        return ['value' => $value, 'name' => basename($path), 'size' => Number::fileSize(filesize($path)), 'image' => null];
    }
}
