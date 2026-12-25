<?php

namespace Ndeblauw\BlueAdmin\Uploads;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Image\Exceptions\CouldNotLoadImage;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;
use Spatie\MediaLibrary\MediaCollections\Filesystem;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/** Gives the media collections of a record the files that a form posted, in that order. */
class MediaSync
{
    /** @var array<int, Media> */
    private array $added = [];

    public function __construct(private PendingFiles $pendingFiles) {}

    /**
     * Call this before saving, so a wrong value stops the form.
     *
     * @param array<string, array<int, mixed>> $files
     */
    public function check(array $files): void
    {
        foreach ($files as $collection => $values) {
            foreach ($values as $value) {
                if (! is_string($value)) {
                    $this->failForMissingFile($collection);
                }

                if (! $this->isStored($value) && $this->pendingFiles->path($value) === null) {
                    $this->failForMissingFile($collection);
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
        try {
            $removed = collect($files)->flatMap(fn (array $values, string $collection): Collection => $this->attachCollection($model, $collection, $values));
        } catch (Throwable $exception) {
            array_map(app(Filesystem::class)->removeAllFiles(...), $this->added);

            throw $exception;
        }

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
        $values = array_unique($values);
        $order = [];

        $this->checkLimit($model, $collection, $values);

        foreach ($values as $value) {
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
        $path = $this->pendingFiles->path($value);

        // Another request can have saved the same form in the meantime.
        if ($path === null) {
            $this->failForMissingFile($collection);
        }

        try {
            return $this->added[] = app(FormFileAdder::class)->setSubject($model)->setFile($path)->preservingOriginal()->toMediaCollection($collection);
        } catch (FileCannotBeAdded) {
            $this->fail($collection, __('The file ":name" is not allowed here.', ['name' => basename($path)]));
        } catch (CouldNotLoadImage) {
            $this->fail($collection, __('The image ":name" is damaged.', ['name' => basename($path)]));
        }
    }

    /** @param array<int, string> $values */
    private function checkLimit(HasMedia $model, string $collection, array $values): void
    {
        $limit = (int) $model->getMediaCollection($collection)?->collectionSizeLimit;

        if ($limit === 0 || count($values) <= $limit) {
            return;
        }

        // Without a new file nothing gets worse, so an older record can still be saved.
        if (collect($values)->every($this->isStored(...))) {
            return;
        }

        $this->fail($collection, trans_choice('Add at most :count file.|Add at most :count files.', $limit));
    }

    private function failForMissingFile(string $collection): never
    {
        $this->fail($collection, __('An uploaded file is no longer available. Add it again.'));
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
