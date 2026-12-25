<?php

namespace Ndeblauw\BlueAdmin\RichText;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Images that were uploaded in an editor, waiting until the record with the text is saved. */
class PendingImages
{
    /** Returns the UUID that the image also gets in the media library. */
    public function store(UploadedFile $file): string
    {
        $uuid = (string) Str::uuid();
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';

        $file->storeAs($this->folder($uuid), "{$name}.{$file->extension()}", $this->diskName());

        return $uuid;
    }

    /** The largest image that the media library accepts, and at most 10 MB. */
    public function maximumBytes(): int
    {
        return min(10 * 1024 * 1024, (int) config('media-library.max_file_size', PHP_INT_MAX));
    }

    /** @param string $name The name or address that the image came from. */
    public function storeContent(string $content, string $name): string
    {
        $uuid = (string) Str::uuid();
        $name = Str::limit(Str::slug(pathinfo((string) parse_url($name, PHP_URL_PATH), PATHINFO_FILENAME)), 80, '') ?: 'image';
        $extension = image_type_to_extension(getimagesizefromstring($content)[2]);

        $this->disk()->put("{$this->folder($uuid)}/{$name}{$extension}", $content);

        return $uuid;
    }

    /** The path on the disk, or null when there is no such image. */
    public function path(string $uuid): ?string
    {
        if (! Str::isUuid($uuid)) {
            return null;
        }

        return $this->disk()->files($this->folder($uuid))[0] ?? null;
    }

    public function forget(string $uuid): void
    {
        if (Str::isUuid($uuid)) {
            $this->disk()->deleteDirectory($this->folder($uuid));
        }
    }

    public function disk(): FilesystemAdapter
    {
        return Storage::disk($this->diskName());
    }

    public function diskName(): string
    {
        return config('blue-admin.filepond_temporary_files_disk', 'local');
    }

    /** The folder on the disk that holds a folder for each image. */
    public function baseFolder(): string
    {
        return 'blue-admin/rich-text';
    }

    private function folder(string $uuid): string
    {
        return $this->baseFolder().'/'.strtolower($uuid);
    }
}
