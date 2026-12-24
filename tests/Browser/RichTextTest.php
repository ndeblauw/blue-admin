<?php

namespace Ndeblauw\BlueAdmin\Tests\Browser;

use Illuminate\Http\UploadedFile;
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

    public function test_an_uploaded_image_is_added_with_its_uuid(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->visitEditors($browser)
                ->attach('#markdown-field [data-ba-image-file]', $this->imagePath())
                ->waitFor('#markdown-field img[data-media]')
                ->type('#markdown-field div:has(> div img[data-media]) > label [data-ba-image-alt]', 'Uploaded');

            $this->assertMatchesRegularExpression(
                '/<figure><img (?=[^>]*data-media="[0-9a-f-]{36}")(?=[^>]*src="[^"]+rich-text-images)(?=[^>]*alt="Uploaded")[^>]*><\/figure>/',
                $this->submit($browser)['markdown'],
            );
        });
    }

    public function test_an_image_can_be_the_only_content(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->visitEditors($browser)->script("document.querySelector('#markdown-field ui-editor').editor.commands.clearContent(true)");
            $browser->attach('#markdown-field [data-ba-image-file]', $this->imagePath())->waitFor('#markdown-field img[data-media]');

            $this->assertStringContainsString('data-media', $this->submit($browser)['markdown']);
        });
    }

    public function test_the_form_waits_for_an_upload(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->visitEditors($browser)->script(<<<'JS'
                const originalFetch = window.fetch;
                window.fetch = (...parameters) => new Promise((resolve) => (window.finishUpload = () => resolve(originalFetch(...parameters))));
                JS);
            $browser->attach('#markdown-field [data-ba-image-file]', $this->imagePath())
                ->waitForTextIn('#markdown-field [role="status"]', 'Uploading')
                ->click('@save')
                ->pause(300)
                ->assertPresent('@save')
                ->script('window.finishUpload()');
            $browser->waitFor('#markdown-field img[data-media]');

            $this->assertStringContainsString('data-media', $this->submit($browser)['markdown']);
        });
    }

    public function test_a_failed_upload_shows_a_message_and_adds_nothing(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->visitEditors($browser)
                ->attach('#markdown-field [data-ba-image-file]', __FILE__)
                ->waitForTextIn('#markdown-field [role="status"]', 'must be an image');

            $this->assertStringNotContainsString('data-media', $this->submit($browser)['markdown']);
        });
    }

    public function test_several_images_can_be_pasted_and_dropped_in_markdown_fields_only(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->visitEditors($browser)->script(<<<'JS'
                const bytes = Uint8Array.from(atob('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='), (character) => character.charCodeAt(0));
                const transfer = () => {
                    const data = new DataTransfer();
                    data.items.add(new File([bytes], 'pasted.png', { type: 'image/png' }));
                    data.items.add(new File([bytes], 'second.png', { type: 'image/png' }));
                    return data;
                };
                const options = { bubbles: true, cancelable: true };
                document.querySelectorAll('#html-field .ProseMirror, #markdown-field .ProseMirror').forEach((editor) => {
                    const { left, top } = editor.querySelector('p').getBoundingClientRect();
                    editor.dispatchEvent(new ClipboardEvent('paste', { ...options, clipboardData: transfer() }));
                    window.dropWasHandled = ! editor.dispatchEvent(new DragEvent('drop', { ...options, clientX: left + 5, clientY: top + 5, dataTransfer: transfer() }));
                });
                JS);
            $browser->waitUntil("document.querySelectorAll('#markdown-field img[data-media]').length === 4")
                ->assertMissing('#html-field img[data-media]')
                ->assertMissing('#html-field [data-ba-image-file]');

            $this->assertTrue($browser->script('return window.dropWasHandled')[0]);
        });
    }

    public function test_pasted_image_data_is_left_out_of_markdown_fields(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->visitEditors($browser)->script(
                "document.querySelector('#markdown-field ui-editor').editor.commands.setContent('<p>a <img src=\"data:image/png;base64,AAAA\"></p>', true)",
            );

            $this->assertStringNotContainsString('data:', $this->submit($browser)['markdown']);
        });
    }

    private function imagePath(): string
    {
        return UploadedFile::fake()->image('photo.png', 40, 30)->move(sys_get_temp_dir(), 'blue-admin-photo.png')->getPathname();
    }

    private function visitEditors(Browser $browser): Browser
    {
        return $browser->visit('/demo/richtext')->waitUntil("[...document.querySelectorAll('ui-editor')].filter((field) => field.editor).length === 3");
    }
}
