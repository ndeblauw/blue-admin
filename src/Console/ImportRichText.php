<?php

namespace Ndeblauw\BlueAdmin\Console;

use Dom\HTMLDocument;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Ndeblauw\BlueAdmin\RichText\ContentComparison;
use Ndeblauw\BlueAdmin\RichText\ImageDownloader;
use Ndeblauw\BlueAdmin\RichText\PendingImages;
use Ndeblauw\BlueAdmin\Traits\HasRichText;
use Throwable;

class ImportRichText extends Command
{
    use ReadsRichTextRecords;

    protected $signature = 'blue-admin:import-rich-text
        {model : The class name of the model}
        {from : The column with HTML, which is not changed}
        {to : The rich text field that gets the markdown}
        {--images : Download the images and attach them to the record}
        {--dry-run : Only show what would be lost}
        {--force : Also replace fields that already have a text}';

    protected $description = 'Convert HTML in one column to markdown in a rich text field';

    public function handle(ContentComparison $comparison): int
    {
        $from = $this->argument('from');
        $to = $this->argument('to');
        $model = $this->modelWithColumns([$from, $to]);

        if ($model === null) {
            return self::FAILURE;
        }

        if (! in_array(HasRichText::class, class_uses_recursive($model), true) || ! in_array($to, $model->richTextFields(), true)) {
            $this->error("`{$to}` is not a rich text field: use the trait HasRichText and add it to \$richText.");

            return self::FAILURE;
        }

        if ($from === $to) {
            $this->error('Import into another column, so the HTML stays available.');

            return self::FAILURE;
        }

        $counts = ['imported' => 0, 'skipped' => 0, 'differing' => 0, 'failed' => 0];

        foreach ($this->records($model) as $record) {
            $html = (string) $record->getRawOriginal($from);

            if (blank($html)) {
                continue;
            }

            if (filled($record->getRawOriginal($to)) && ! $this->option('force')) {
                $counts['skipped']++;

                continue;
            }

            try {
                $losses = $this->import($record, $html, $to, $comparison);
            } catch (Throwable $exception) {
                $this->report($record, ["not imported: {$exception->getMessage()}"]);
                $counts['failed']++;

                continue;
            }

            $this->report($record, $losses);
            $counts['imported']++;
            $counts['differing'] += $losses === [] ? 0 : 1;
        }

        $verb = $this->option('dry-run') ? 'would be imported' : 'imported';
        $this->comment("{$counts['imported']} {$verb}, {$counts['skipped']} skipped because they have a text, {$counts['differing']} with lost content, {$counts['failed']} failed.");

        return $counts['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** @return array<int, string> */
    private function import(Model $record, string $html, string $field, ContentComparison $comparison): array
    {
        $withImages = $this->option('images') && ! $this->option('dry-run');
        $record->fillRichText($field, $withImages ? $this->withDownloadedImages($record, $html) : $html);
        $losses = $comparison->losses($html, $record->richTextForEditor($field));

        if ($this->option('dry-run')) {
            return $losses;
        }

        $record->getConnection()->transaction(function () use ($record): void {
            $record->timestamps = false;
            $record->saveQuietly();
            $record->attachRichTextMedia();
        });
        $record->cleanUpRichTextMedia();

        return $losses;
    }

    /** Stores the images the way the editor does, so saving the record attaches them. */
    private function withDownloadedImages(Model $record, string $html): string
    {
        $document = HTMLDocument::createFromString("<!DOCTYPE html><body>{$html}</body>", LIBXML_NOERROR, 'UTF-8');
        $uuids = [];

        foreach ($document->querySelectorAll('img[src]') as $image) {
            $url = trim($image->getAttribute('src'));

            if (! array_key_exists($url, $uuids)) {
                $content = app(ImageDownloader::class)->download($url);
                $uuids[$url] = $content === null ? null : app(PendingImages::class)->storeContent($content, $url);
            }

            if ($uuids[$url] === null) {
                $this->report($record, ['image kept its address: '.mb_strimwidth($url, 0, 200, '...')]);

                continue;
            }

            $image->setAttribute('data-media', $uuids[$url]);
        }

        return $document->body->innerHTML;
    }
}
