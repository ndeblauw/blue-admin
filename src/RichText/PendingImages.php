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

    private function folder(string $uuid): string
    {
        return 'blue-admin/rich-text/'.strtolower($uuid);
    }
}
