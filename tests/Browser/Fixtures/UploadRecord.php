<?php

namespace Ndeblauw\BlueAdmin\Tests\Browser\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class UploadRecord extends Model
{
    protected $guarded = [];

    /** @param array<string, mixed>|callable $filters */
    public function getMedia(string $collectionName = 'default', array|callable $filters = []): MediaCollection
    {
        $files = match ($collectionName) {
            'photo' => [1 => ['photo.png', 'image/png']],
            'attachments' => [2 => ['Report "2027" <b>.pdf', 'application/pdf'], 3 => ['budget.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']],
            'locked' => [4 => ['locked.pdf', 'application/pdf']],
            default => [],
        };

        return new MediaCollection(array_map(
            fn (int $id, array $file): Media => (new Media)->forceFill([
                'id' => $id,
                'name' => $file[0],
                'file_name' => $file[0],
                'mime_type' => $file[1],
                'size' => 2048,
                'disk' => 'public',
                'collection_name' => $collectionName,
            ]),
            array_keys($files),
            $files,
        ));
    }
}
