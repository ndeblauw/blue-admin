<?php

namespace Ndeblauw\BlueAdmin\Console;

use Dom\Element;
use Illuminate\Console\Command;
use Ndeblauw\BlueAdmin\RichText\ContentComparison;
use Ndeblauw\BlueAdmin\RichText\HtmlToMarkdown;
use Ndeblauw\BlueAdmin\RichText\MarkdownToHtml;

class CheckRichText extends Command
{
    use ReadsRichTextRecords;

    protected $signature = 'blue-admin:check-rich-text
        {model : The class name of the model}
        {field : The column with the text}
        {--markdown : The column already contains markdown}';

    protected $description = 'List the records that lose content when they are saved as markdown';

    public function handle(HtmlToMarkdown $htmlToMarkdown, MarkdownToHtml $markdownToHtml, ContentComparison $comparison): int
    {
        $field = $this->argument('field');
        $model = $this->modelWithColumns([$field]);

        if ($model === null) {
            return self::FAILURE;
        }

        $checked = 0;
        $differing = 0;
        $toHtml = fn (string $markdown): string => $markdownToHtml->convert($markdown, fn (string $uuid): string => "/{$uuid}");

        foreach ($this->records($model) as $record) {
            $text = (string) $record->getRawOriginal($field);
            $html = $this->option('markdown') ? $toHtml($text) : $text;
            $markdown = $htmlToMarkdown->convert($html, fn (Element $image): ?string => $image->getAttribute('data-media'));
            $losses = $comparison->losses($html, $toHtml($markdown));

            $this->report($record, $losses);
            $checked++;
            $differing += $losses === [] ? 0 : 1;
        }

        $this->comment("{$checked} checked, {$differing} would lose content.");

        return $differing === 0 ? self::SUCCESS : self::FAILURE;
    }
}
