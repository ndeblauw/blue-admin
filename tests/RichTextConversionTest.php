<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Dom\Element;
use Dom\HTMLDocument;
use Ndeblauw\BlueAdmin\RichText\HtmlToMarkdown;
use Ndeblauw\BlueAdmin\RichText\MarkdownToHtml;
use PHPUnit\Framework\Attributes\DataProvider;

class RichTextConversionTest extends TestCase
{
    private const UUID = '0b8f7a52-6f0e-4b7e-9a59-3f1f0c1d2e3f';

    /** @return array<string, array{string, string}> */
    public static function constructs(): array
    {
        return [
            'paragraphs' => ['<p>One</p><p>Two</p>', "One\n\nTwo"],
            'headings' => ['<h1>A</h1><h2>B</h2><h3>C</h3><h4>D</h4><h5>E</h5><h6>F</h6>', "# A\n\n## B\n\n### C\n\n#### D\n\n##### E\n\n###### F"],
            'marks' => ['<p><strong>b</strong> <em>i</em> <del>s</del> <code>c</code></p>', '**b** *i* ~~s~~ `c`'],
            'nested marks' => ['<p><strong>a <em>b</em> c</strong></p>', '**a *b* c**'],
            'link' => ['<p>See <a href="https://example.com/a?b=1&amp;c=2" title="The &quot;site&quot;">the <strong>site</strong></a>.</p>', 'See [the **site**](https://example.com/a?b=1&c=2 "The \"site\"").'],
            'hard break' => ["<p>One<br />\nTwo</p>", "One\\\nTwo"],
            'nested list' => ["<ul>\n<li>One\n<ul>\n<li>Deep</li>\n</ul>\n</li>\n<li>Two</li>\n</ul>", "- One\n  - Deep\n- Two"],
            'numbered list' => ["<ol start=\"3\">\n<li>Three</li>\n<li>Four</li>\n</ol>", "3. Three\n4. Four"],
            'list with paragraphs' => ["<ul>\n<li>\n<p>One</p>\n<p>More</p>\n</li>\n<li>\n<p>Two</p>\n</li>\n</ul>", "- One\n\n  More\n\n- Two"],
            'quote' => ["<blockquote>\n<p>One</p>\n<p>Two</p>\n</blockquote>", "> One\n>\n> Two"],
            'code block' => ["<pre><code class=\"language-php\">if (\$a) {\n\n    b();\n}\n</code></pre>", "```php\nif (\$a) {\n\n    b();\n}\n```"],
            'rule' => ['<p>a</p><hr /><p>b</p>', "a\n\n___\n\nb"],
            'table' => ['<table><thead><tr><th>A</th><th>B</th></tr></thead><tbody><tr><td>1 | 2</td><td><strong>x</strong></td></tr></tbody></table>', "| A | B |\n| --- | --- |\n| 1 \\| 2 | **x** |"],
            'image' => ['<figure><img src="https://example.com/a.png" alt="An [image]" /></figure>', '![An \[image\]](https://example.com/a.png)'],
            'image with a caption' => ['<figure><img src="https://example.com/a.png" alt="Alt" /><figcaption>The caption</figcaption></figure>', '![Alt](https://example.com/a.png "The caption")'],
            'linked image' => ['<figure><a href="https://example.com"><img src="https://example.com/a.png" alt="" /></a></figure>', '[![](https://example.com/a.png)](https://example.com)'],
            'image inside text' => ['<p>a <img src="/a.png" alt="x" /> b</p>', 'a ![x](/a.png) b'],
        ];
    }

    #[DataProvider('constructs')]
    public function test_a_construct_survives_in_both_directions(string $html, string $markdown): void
    {
        $this->assertSame($markdown, $this->toMarkdown($html));
        $this->assertSame($this->withoutLineBreaks($html), $this->withoutLineBreaks($this->toHtml($markdown)));
    }

    /** @return array<string, array{string, string}> */
    public static function editorHtml(): array
    {
        return [
            'list items with a paragraph' => ['<ul><li><p>One</p><ul><li><p>Deep</p></li></ul></li><li><p>Two</p></li></ul>', "- One\n  - Deep\n- Two"],
            'table cells with a paragraph' => ['<table style="min-width: 50px"><colgroup><col></colgroup><tbody><tr><th colspan="1"><p>A</p></th></tr><tr><td><p>1</p><p>2</p></td></tr></tbody></table>', "| A |\n| --- |\n| 1 2 |"],
            'merged cells' => ['<table><tr><td colspan="2">A</td></tr><tr><td rowspan="2">B</td><td>C</td></tr><tr><td>D</td></tr></table>', "| A |  |\n| --- | --- |\n| B | C |\n|  | D |"],
            'tables without a header' => ['<figure class="table"><table><tbody><tr><td>A</td><td>B</td></tr></tbody></table></figure>', "| A | B |\n| --- | --- |"],
            'old tags' => ['<div><b>b</b> <i>i</i> <s>s</s> <strike>t</strike></div>', '**b** *i* ~~s~~ ~~t~~'],
            'marks without a markdown form' => ['<p style="text-align: center"><u>u</u> <mark>m</mark> H<sub>2</sub>O</p>', 'u m H2O'],
            'text without a paragraph' => ['One<p>Two</p>Three', "One\n\nTwo\n\nThree"],
            'paragraph inside a mark' => ['<strong><p>One</p><p>Two</p></strong>', "**One**\n\n**Two**"],
            'image inside a link in a figure' => ['<a href="https://a.be"><figure><img src="/a.png"></figure></a>', '[![](/a.png)](https://a.be)'],
            'heading with a break' => ['<h2>One<br>Two</h2>', '## One Two'],
            'list directly inside a list' => ['<ul><li>One</li><ul><li>Deep</li></ul></ul>', "- One\n  - Deep"],
            'two lists after each other' => ['<ul><li>a</li></ul><ul><li>b</li></ul>', "- a\n\n* b"],
            'embedded frame' => ['<iframe src="https://www.youtube.com/embed/x"></iframe>', '[https://www.youtube.com/embed/x](https://www.youtube.com/embed/x)'],
            'empty paragraphs' => ['<p></p><p>&nbsp;</p><p>a</p><p><br></p>', 'a'],
            'scripts' => ['<p>a</p><script>alert(1)</script><style>p{}</style>', 'a'],
            'script link' => ['<p><a href=" java&#10;script:alert(1)">a</a></p>', 'a'],
            'link without a target' => ['<p><a name="top">a</a><a href="https://a.be"></a></p>', 'a'],
            'embedded image data' => ['<p>a<img src="data:image/png;base64,AAAA"></p>', 'a'],
            'address with spaces and brackets' => ['<p><a href="https://a.be/a b(c">x</a></p>', '[x](<https://a.be/a%20b(c>)'],
            'address that looks like an entity' => ['<p><a href="https://a.be/?a=1&amp;amp;copy=2">x</a></p>', '[x](https://a.be/?a=1\&amp;copy=2)'],
            'list that starts with a nested list' => ['<ul><ul><li>a</li></ul></ul>', '- - a'],
            'loose content in a list' => ['<ul>x<p>y</p><li>b</li></ul>', "- x\n- y\n- b"],
            'breaks in preformatted text' => ['<pre>one<br>two</pre>', "```\none\ntwo\n```"],
            'text in a figure' => ['<figure><img src="/a.png"><p>Text</p><figcaption>Cap</figcaption></figure>', "![](/a.png)\n\nText\n\nCap"],
            'caption with a link' => ['<figure><img src="/a.png"><figcaption>By <a href="/x">Ada</a></figcaption></figure>', "![](/a.png)\n\nBy [Ada](/x)"],
            'bars in titles in a table' => ['<table><tr><td><img src="/a.png" title="x|y"></td><td><a href="/a" title="x\\|y">keep</a></td></tr></table>', "| ![](/a.png \"x\\|y\") | [keep](/a \"x\\\\\\|y\") |\n| --- | --- |"],
            'nothing' => ['', ''],
        ];
    }

    #[DataProvider('editorHtml')]
    public function test_other_html_becomes_plain_markdown(string $html, string $markdown): void
    {
        $this->assertSame($markdown, $this->toMarkdown($html));
        $this->assertStable($html);
    }

    /** @return array<string, array{string}> */
    public static function trickyHtml(): array
    {
        return [
            'bold before a letter' => ['<p><strong>Note:</strong>text</p>'],
            'bold after a letter' => ['<p>a<strong>(b)</strong>c</p>'],
            'spaces inside bold' => ['<p>a<strong> b </strong>c</p>'],
            'break inside bold' => ['<p><strong>a<br></strong>b</p>'],
            'marks that touch' => ['<p><strong>a</strong><em>b</em><strong><em>c</em></strong><em>d</em></p>'],
            'bold spaces' => ['<p>a<strong> </strong>b<em>&nbsp;</em>c</p>'],
            'bold link in a word' => ['<p>a<strong><a href="https://a.be">b</a></strong>c</p>'],
            'exclamation mark before a link' => ['<p>Hi!<a href="https://a.be">b</a></p>'],
            'code with backticks' => ['<p><code>`a``b</code> <code> </code></p>'],
            'numbered list inside a list' => ['<ul><li>a<ol start="4"><li>b</li></ol></li></ul>'],
            'empty list items' => ['<ul><li></li><li>a<ul><li></li></ul></li></ul>'],
            'rule inside a list' => ['<ul><li><hr></li><li>a</li></ul>'],
            'heading that ends with a hash' => ['<h2>C #</h2><h2>#</h2>'],
        ];
    }

    #[DataProvider('trickyHtml')]
    public function test_tricky_html_keeps_its_text(string $html): void
    {
        $this->assertSame($this->text($html), $this->text($this->toHtml($this->toMarkdown($html))));
        $this->assertStable($html);
    }

    /** @return array<int, array{string}> */
    public static function textLikeMarkdown(): array
    {
        return array_map(fn (string $text): array => [$text], [
            '1. one', '2) two', '# one', '#one', '- one', '+ one', '-', '---', '===', '* one', '**one**', '_one_', 'snake_case_name', '`one`', '~~~', '~one~',
            '> one', '<b>one</b>', '&amp;', '&copy 1', '[one](two)', '![one](two)', '[one]: two', 'a \\ b', 'a\\', '\\*', '| a | b |', ':--', 'https://a.be/_b_*c*', '!', "\u{a0}one\u{a0}", 'É*é*É',
        ]);
    }

    #[DataProvider('textLikeMarkdown')]
    public function test_text_that_looks_like_markdown_stays_text(string $text): void
    {
        foreach (['<p>%s</p>', '<ul><li>%s</li></ul>', '<h2>%s</h2>', '<p>a<br>%s</p>', '<p>a <strong>%s</strong></p>', '<table><tr><th>a</th></tr><tr><td>%s</td></tr></table>', '<p><img src="/a.png" alt="%s">a</p>'] as $template) {
            $html = sprintf($template, htmlspecialchars($text));
            $result = $this->toHtml($this->toMarkdown($html));

            $this->assertSame($this->text($html), $this->text($result), $this->toMarkdown($html));
            $this->assertSame($this->tags($html), $this->tags($result), $this->toMarkdown($html));
        }
    }

    public function test_random_documents_keep_their_content(): void
    {
        mt_srand(20261224);

        for ($number = 0; $number < 300; $number++) {
            $html = $this->randomBlocks(3);
            $markdown = $this->toMarkdown($html);
            $result = $this->toHtml($markdown);

            $this->assertSame($this->text($html), $this->text($result), "{$html}\n\n{$markdown}");
            $this->assertSame($this->tags($html, inline: false), $this->tags($result, inline: false), "{$html}\n\n{$markdown}");
            $this->assertStable($result);
        }
    }

    public function test_markdown_is_shown_as_safe_html(): void
    {
        $html = $this->toHtml("<script>alert(1)</script>\n\n[a](javascript:alert(1)) ![b](data:text/html,x) <img src=x onerror=alert(1)>");

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('data:', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
    }

    public function test_media_images_use_their_uuid(): void
    {
        $markdown = '![Alt](media:'.self::UUID.' "Caption")';
        $html = app(MarkdownToHtml::class)->convert($markdown, fn (string $uuid): string => "/media/{$uuid}.png");

        $this->assertSame(
            '<figure><img data-media="'.self::UUID.'" src="/media/'.self::UUID.'.png" alt="Alt" /><figcaption>Caption</figcaption></figure>',
            trim($html),
        );
        $this->assertSame($markdown, app(HtmlToMarkdown::class)->convert($html, fn (Element $image): ?string => $image->getAttribute('data-media')));
    }

    public function test_an_unknown_media_image_is_left_out(): void
    {
        $html = app(MarkdownToHtml::class)->convert("a\n\n![Alt](media:".self::UUID.' "Caption")', fn (): ?string => null);

        $this->assertSame('<p>a</p>', trim($html));
    }

    private function toMarkdown(string $html): string
    {
        return app(HtmlToMarkdown::class)->convert($html);
    }

    private function toHtml(string $markdown): string
    {
        return app(MarkdownToHtml::class)->convert($markdown);
    }

    private function assertStable(string $html): void
    {
        $markdown = $this->toMarkdown($html);

        $this->assertSame($markdown, $this->toMarkdown($this->toHtml($markdown)), "{$html}\n\n{$markdown}");
    }

    private function withoutLineBreaks(string $html): string
    {
        return preg_replace('/>\n|\n</', '$0', str_replace(">\n", '>', str_replace("\n</", '</', trim($html))));
    }

    private function text(string $html): string
    {
        $document = HTMLDocument::createFromString("<!DOCTYPE html><body>{$html}</body>", LIBXML_NOERROR);

        return preg_replace('/[\s\x{a0}]+/u', '', $document->body->textContent);
    }

    /** @return array<string, int> */
    private function tags(string $html, bool $inline = true): array
    {
        $document = HTMLDocument::createFromString("<!DOCTYPE html><body>{$html}</body>", LIBXML_NOERROR);
        $names = ['h2', 'h3', 'li', 'ul', 'ol', 'blockquote', 'table', 'tr', 'pre', 'hr', 'a', 'img', ...($inline ? ['strong', 'em', 'del', 'code'] : [])];

        return array_combine($names, array_map(fn (string $name): int => $document->querySelectorAll($name)->length, $names));
    }

    private function randomBlocks(int $depth): string
    {
        $blocks = '';

        foreach (range(1, mt_rand(1, 4)) as $ignored) {
            $blocks .= match (mt_rand(0, $depth > 0 ? 9 : 4)) {
                0, 1, 2 => '<p>x'.$this->randomInline().'</p>',
                3 => '<h2>x'.$this->randomInline().'</h2>',
                4 => "<pre><code>a\n  ```\n\n*b*\n</code></pre>",
                5 => '<blockquote>'.$this->randomBlocks($depth - 1).'</blockquote>',
                6 => '<ul>'.$this->randomItems($depth - 1).'</ul>',
                7 => '<ol start="'.mt_rand(1, 12).'">'.$this->randomItems($depth - 1).'</ol>',
                8 => '<table><tr><th>x'.$this->randomInline().'</th><th>b</th></tr><tr><td>'.$this->randomInline().'</td><td></td></tr></table>',
                9 => '<hr>',
            };
        }

        return $blocks;
    }

    private function randomItems(int $depth): string
    {
        $items = '';

        foreach (range(1, mt_rand(1, 3)) as $ignored) {
            $items .= '<li>'.(mt_rand(0, 1) ? '<p>x'.$this->randomInline().'</p>' : '').$this->randomBlocks($depth).'</li>';
        }

        return $items;
    }

    private function randomInline(): string
    {
        $pieces = ['word', ' ', 'a b', '.', ':', '(', ')', '"', '*', '_', '`', '[', ']', '!', '&lt;b&gt;', '&amp;lt;', '~', '\\', '|', '#', '- ', '1. ', 'é', '€', '&nbsp;', "\n"];
        $html = '';

        foreach (range(1, mt_rand(1, 7)) as $ignored) {
            $text = $pieces[array_rand($pieces)];
            $html .= match (mt_rand(0, 9)) {
                0 => "<strong>{$text}</strong>",
                1 => "<em>{$text}</em>",
                2 => "<strong>{$text}<em>{$pieces[array_rand($pieces)]}</em></strong>",
                3 => '<a href="https://a.be/?b='.mt_rand().'&amp;c=(2)">x'.$text.'</a>',
                4 => "<code>x{$text}</code>",
                5 => "<del>{$text}</del>",
                6 => 'x<br>x',
                7 => '<img src="/a.png" alt="x">',
                default => $text,
            };
        }

        return $html;
    }
}
