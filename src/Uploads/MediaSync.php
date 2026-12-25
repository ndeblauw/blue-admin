<?php

namespace Ndeblauw\BlueAdmin\Uploads;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Gives the media collections of a record the files that a form posted, in that order. */
class MediaSync
{
    public function __construct(private PendingFiles $pendingFiles) {}

    /**
     * Call this before saving, so a wrong value stops the form.
     *
     * @param array<string, array<int, string>> $files
     */
    public function check(array $files): void
    {
        foreach ($files as $collection => $values) {
            foreach ($values as $value) {
                if (! $this->isStored($value) && $this->pendingFiles->path($value) === null) {
                    $this->fail($collection, __('An uploaded file is no longer available. Add it again.'));
                }
            }
        }
    }

    /**
     * Call this in the transaction that saves the record.
     *
     * @param array<string, array<int, string>> $files
     * @return Collection<int, Media> The media to delete after the transaction, because deleted files do not come back when it fails.
     */
    public function attach(HasMedia $model, array $files): Collection
    {
        // The media library itself deletes older files of a collection with a limit, so those go last.
        $collections = collect($files)->sortBy(fn (array $values, string $collection): int => (int) $model->getMediaCollection($collection)?->collectionSizeLimit);

        $removed = $collections->flatMap(fn (array $values, string $collection): Collection => $this->attachCollection($model, $collection, $values));

        $model->unsetRelation('media');

        return $removed->values();
    }

    /**
     * @param Collection<int, Media> $removed
     * @param array<string, array<int, string>> $files
     */
    public function cleanUp(Collection $removed, array $files): void
    {
        $removed->each->delete();

        collect($files)->flatten()->reject($this->isStored(...))->each($this->pendingFiles->forget(...));
    }

    /**
     * @param array<int, string> $values
     * @return Collection<int, Media>
     */
    private function attachCollection(HasMedia $model, string $collection, array $values): Collection
    {
        $current = $model->getMedia($collection)->keyBy('id')->toBase();
        $order = [];

        foreach (array_unique($values) as $value) {
            if (! $this->isStored($value)) {
                $order[] = $this->add($model, $collection, $value)->getKey();

                continue;
            }

            $id = Str::after($value, 'existing_file_');

            if ($current->has($id)) {
                $order[] = (int) $id;
            }
        }

        $model->getMediaModel()::setNewOrder($order);

        return $current->except($order)->values();
    }

    private function add(HasMedia $model, string $collection, string $value): Media
    {
        $path = (string) $this->pendingFiles->path($value);

        try {
            return $model->addMedia($path)->preservingOriginal()->toMediaCollection($collection);
        } catch (FileCannotBeAdded) {
            $this->fail($collection, __('The file ":name" is not allowed here.', ['name' => basename($path)]));
        }
    }

    private function isStored(string $value): bool
    {
        return str_starts_with($value, 'existing_file_');
    }

    private function fail(string $collection, string $message): never
    {
        throw ValidationException::withMessages([$collection => $message]);
    }
}
