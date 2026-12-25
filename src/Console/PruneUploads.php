<?php

namespace Ndeblauw\BlueAdmin\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Ndeblauw\BlueAdmin\RichText\PendingImages;
use Ndeblauw\BlueAdmin\Uploads\PendingFiles;

class PruneUploads extends Command
{
    protected $signature = 'blue-admin:prune-uploads
        {--hours=24 : Keep uploads that are newer than this}';

    protected $description = 'Remove uploaded files of forms that were never saved';

    public function handle(PendingFiles $pendingFiles, PendingImages $pendingImages): int
    {
        $hours = filter_var($this->option('hours'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($hours === false) {
            $this->error('The number of hours must be 1 or more.');

            return self::FAILURE;
        }

        if (trim($pendingFiles->folder(), './\\ ') === '') {
            $this->error('Set blue-admin.filepond_temporary_files_path to a folder that only holds uploads.');

            return self::FAILURE;
        }

        $before = now()->subHours($hours)->getTimestamp();
        $removed = $this->prune($pendingFiles->disk(), $pendingFiles->folder(), $before)
            + $this->prune($pendingImages->disk(), $pendingImages->baseFolder(), $before);

        $this->info("Removed {$removed} files.");

        return self::SUCCESS;
    }

    /** Every upload has a folder of its own, so files directly in the main folder are not uploads. */
    private function prune(Filesystem $disk, string $mainFolder, int $before): int
    {
        $removed = 0;

        foreach ($disk->directories($mainFolder) as $folder) {
            $oldFiles = array_filter($disk->files($folder), fn (string $file): bool => $disk->lastModified($file) < $before);

            $disk->delete($oldFiles);
            $removed += count($oldFiles);

            if ($disk->allFiles($folder) === [] && $oldFiles !== []) {
                $disk->deleteDirectory($folder);
            }
        }

        return $removed;
    }
}
