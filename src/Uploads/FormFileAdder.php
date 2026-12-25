<?php

namespace Ndeblauw\BlueAdmin\Uploads;

use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\Conversions\ImageGenerators\ImageGeneratorFactory;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\FileAdder;
use Spatie\MediaLibrary\MediaCollections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\ResponsiveImages\Jobs\GenerateResponsiveImagesJob;
use Throwable;

/** Adds a file in a transaction: files on the disk do not come back, or go away, when that transaction fails. */
class FormFileAdder extends FileAdder
{
    protected function processMediaItem(HasMedia $model, Media $media, FileAdder $fileAdder): void
    {
        try {
            parent::processMediaItem($model, $media, $fileAdder);
        } catch (Throwable $exception) {
            if ($media->exists) {
                $this->filesystem->removeAllFiles($media);
            }

            throw $exception;
        }
    }

    /** Without the limit, because the media library deletes the oldest files right away. MediaSync guards the limit. */
    protected function getMediaCollection(string $collectionName): ?MediaCollection
    {
        $collection = parent::getMediaCollection($collectionName);

        if ($collection === null) {
            return null;
        }

        $unlimitedCollection = clone $collection;
        $unlimitedCollection->collectionSizeLimit = false;

        return $unlimitedCollection;
    }

    /** A queue worker cannot find the media before the transaction is committed. */
    protected function checkGenerateResponsiveImages(Media $media): void
    {
        if (! $this->getMediaCollection($media->collection_name)?->generateResponsiveImages) {
            return;
        }

        DB::afterCommit(function () use ($media): void {
            if (ImageGeneratorFactory::forMedia($media) === null) {
                return;
            }

            $jobClass = config('media-library.jobs.generate_responsive_images', GenerateResponsiveImagesJob::class);

            dispatch((new $jobClass($media))
                ->onConnection(config('media-library.queue_connection_name') ?: null)
                ->onQueue(config('media-library.queue_name') ?: null));
        });
    }
}
