<?php

namespace Ndeblauw\BlueAdmin\Tests\Browser;

use Laravel\Dusk\Browser;
use Ndeblauw\BlueAdmin\Tests\Browser\Fixtures\RichTextRecord;

class RichTextTest extends DuskTestCase
{
    public function test_saving_without_changes_submits_the_same_html(): void
    {
        $this->browse(function (Browser $browser): void {
            $submitted = $this->submit($this->visitEditors($browser));

            $this->assertSame(RichTextRecord::HTML, $submitted['html']);
            $this->assertStringContainsString('<strong>bold</strong>', $submitted['markdown']);
            $this->assertArrayNotHasKey('locked', $submitted);
        });
    }

    public function test_saving_without_flux_javascript_submits_the_same_html(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->assertSame(RichTextRecord::HTML, $this->submit($browser->visit('/demo/richtext?noflux=1'))['html']);
        });
    }

    public function test_an_edit_keeps_images_frames_tables_alignment_and_links(): void
    {
        $this->browse(function (Browser $browser): void {
            $html = $this->submit($this->visitEditors($browser)->keys('#html-field .ProseMirror h4', '{end}', '!'))['html'];

            $this->assertStringContainsString('<h4>Small!</h4>', $html);
            $this->assertMatchesRegularExpression('/<p style="text-align: center;?">Centre/', $html);
            $this->assertMatchesRegularExpression('/<p style="text-align: justify;?">Wide/', $html);
            $this->assertStringContainsString('<figure class="image image-style-side"><a href="https://a.be"><img src="/a.png" alt="A" width="10"></a><figcaption>Caption</figcaption></figure>', $html);
            $this->assertStringContainsString('In <img src="/b.png" alt="B" style="width:20px"> text <a href="https://a.be/page">link</a>', $html);
            $this->assertStringContainsString('<iframe src="https://example.invalid/video" width="300" allowfullscreen=""></iframe>', $html);
            $this->assertStringContainsString('Head', strip_tags($html, '<th>'));
            $this->assertStringContainsString('<td', $html);
        });
    }

    public function test_clearing_an_editor_submits_an_empty_value(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->visitEditors($browser)->script("document.querySelector('#markdown-field ui-editor').editor.commands.clearContent(true)");

            $submitted = $this->submit($browser);
            $this->assertSame('', $submitted['markdown']);
            $this->assertSame(RichTextRecord::HTML, $submitted['html']);
        });
    }

    public function test_the_heading_list_shows_and_changes_the_heading(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->visitEditors($browser)
                ->click('#markdown-field .ProseMirror h2')
                ->waitUntil("document.querySelector('#markdown-field [data-ba-heading]').value === '2'")
                ->select('#markdown-field [data-ba-heading]', '4');

            $this->assertStringContainsString('<h4>Title</h4>', $this->submit($browser)['markdown']);
        });
    }

    public function test_the_description_and_caption_of_an_image_can_be_changed(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->visitEditors($browser)
                ->type('#markdown-field [data-ba-image-alt]', 'New "alt"')
                ->type('#markdown-field [data-ba-image-caption]', 'New <caption>');

            $this->assertStringContainsString(
                '<figure><img src="/a.png" alt="New &quot;alt&quot;"><figcaption>New &lt;caption&gt;</figcaption></figure>',
                $this->submit($browser)['markdown'],
            );
        });
    }

    public function test_only_html_fields_offer_what_markdown_cannot_store(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->visitEditors($browser)
                ->assertPresent('#html-field [data-editor="underline"]')
                ->assertPresent('#html-field [data-editor="align"]')
                ->assertMissing('#markdown-field [data-editor="underline"]')
                ->assertMissing('#markdown-field [data-editor="align"]');

            $marks = $browser->script("return Object.keys(document.querySelector('#markdown-field ui-editor').editor.schema.marks).sort()")[0];
            $this->assertSame(['bold', 'code', 'italic', 'link', 'strike'], $marks);
        });
    }

    public function test_a_script_in_a_stored_image_does_not_run(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->visitEditors($browser)->script(<<<'JS'
                document.querySelector('#html-field ui-editor').editor.commands.setContent('<figure><img src="/none.png" onerror="window.hacked = 1"></figure><p><img src="/none.png" onerror="window.hacked = 1"></p>', true)
                JS);
            $browser->pause(500);

            $this->assertNull($browser->script('return window.hacked')[0]);
            $this->assertStringNotContainsString('onerror', $this->submit($browser)['html']);
        });
    }

    private function visitEditors(Browser $browser): Browser
    {
        return $browser->visit('/demo/richtext')->waitUntil("[...document.querySelectorAll('ui-editor')].filter((field) => field.editor).length === 3");
    }
}
