<?php

namespace Ndeblauw\BlueAdmin\Uploads;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Files that were uploaded in a form, waiting until the record is saved. A form knows a file by its encrypted path. */
class PendingFiles
{
    public function store(UploadedFile $file): string
    {
        $name = $file->getClientOriginalName();
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $shortName = Str::limit(pathinfo($name, PATHINFO_FILENAME), 60, '').($extension === '' ? '' : ".{$extension}");

        $path = $file->storeAs($this->folder().'/'.Str::random(), $shortName, $this->diskName());

        if ($path === false) {
            throw new RuntimeException('The uploaded file could not be stored.');
        }

        return Crypt::encryptString($this->disk()->path($path));
    }

    /** The full path, or null when the value was changed or the file is gone. */
    public function path(string $value): ?string
    {
        try {
            $path = realpath(Crypt::decryptString($value));
        } catch (DecryptException) {
            return null;
        }

        if ($path === false || ! is_file($path)) {
            return null;
        }

        $basePath = realpath($this->basePath());

        if ($basePath === false) {
            return null;
        }

        return str_starts_with($path, $basePath.DIRECTORY_SEPARATOR) ? $path : null;
    }

    public function forget(string $value): void
    {
        $path = $this->path($value);

        if ($path === null) {
            return;
        }

        unlink($path);
        @rmdir(dirname($path));
    }

    /** The largest file that both PHP and the media library accept. */
    public function maximumBytes(): int
    {
        return (int) min(UploadedFile::getMaxFilesize(), config('media-library.max_file_size', PHP_INT_MAX));
    }

    public function basePath(): string
    {
        return $this->disk()->path($this->folder());
    }

    /** The folder on the disk. */
    public function folder(): string
    {
        return config('blue-admin.filepond_temporary_files_path') ?: 'filepond';
    }

    public function disk(): FilesystemAdapter
    {
        return Storage::disk($this->diskName());
    }

    private function diskName(): string
    {
        return config('blue-admin.filepond_temporary_files_disk') ?: 'local';
    }
}
