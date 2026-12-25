<?php

namespace Ndeblauw\BlueAdmin\Tests\Browser;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Laravel\Dusk\Browser;

class UploadContractTest extends DuskTestCase
{
    public function test_an_empty_create_form_submits_its_values(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->assertSame([], $this->submittedFiles($browser->visit('/demo/uploads/create')));
        });
    }

    public function test_new_files_are_submitted(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/uploads/create');
            $this->upload($browser, 'photo', 'one.png');
            $this->upload($browser, 'attachments', 'two.pdf');
            $this->upload($browser, 'attachments', 'three.pdf');

            $this->assertSame(['photo' => 'new:one.png', 'attachments' => ['new:two.pdf', 'new:three.pdf']], $this->submittedFiles($browser));
        });
    }

    public function test_an_edit_form_without_changes_submits_the_stored_files(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->assertSame(
                ['photo' => 'existing_file_1', 'attachments' => ['existing_file_2', 'existing_file_3']],
                $this->submittedFiles($browser->visit('/demo/uploads/edit')),
            );
        });
    }

    public function test_removed_files_are_not_submitted(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/uploads/edit');
            $this->remove($browser, 'photo');
            $this->remove($browser, 'attachments');

            $this->assertSame(['attachments' => ['existing_file_3']], $this->submittedFiles($browser));
        });
    }

    public function test_a_single_field_takes_a_new_file_after_the_old_one_is_removed(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/uploads/edit')
                ->assertMissing('#photo [data-ba-dropzone]')
                ->assertSeeIn('#photo', 'To replace this file, remove it first.')
                ->assertDontSeeIn('#attachments', 'remove');
            $this->remove($browser, 'photo');
            $browser->assertVisible('#photo [data-ba-dropzone]')->assertDontSeeIn('#photo', 'remove it first');
            $this->upload($browser, 'photo', 'one.png');
            $browser->assertMissing('#photo [data-ba-dropzone]')->assertSeeIn('#photo', 'To replace this file, remove it first.');

            $this->assertSame('new:one.png', $this->submittedFiles($browser)['photo']);
        });
    }

    public function test_files_are_submitted_in_their_new_order(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/uploads/edit')->click('#attachments [data-ba-file]:first-child [data-ba-file-down]');

            $this->assertSame(['existing_file_3', 'existing_file_2'], $this->submittedFiles($browser)['attachments']);
        });
    }

    public function test_a_validation_error_keeps_the_list(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/uploads/edit?fail=1');
            $this->remove($browser, 'photo');
            $this->remove($browser, 'attachments');
            $this->upload($browser, 'attachments', 'two.pdf');
            $browser->click('#attachments [data-ba-file]:last-child [data-ba-file-up]')
                ->click('@save')
                ->waitForText('This title is not allowed.')
                ->assertSeeIn('#attachments', 'two.pdf');

            $this->assertSame(['attachments' => ['new:two.pdf', 'existing_file_3']], $this->submittedFiles($browser));
        });
    }

    public function test_saving_without_flux_javascript_keeps_the_files(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->assertSame(
                ['photo' => 'existing_file_1', 'attachments' => ['existing_file_2', 'existing_file_3'], 'locked' => 'existing_file_4'],
                $this->submittedFiles($browser->visit('/demo/uploads/edit?noflux=1'), withLocked: true),
            );
        });
    }

    public function test_the_form_waits_for_an_upload(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/uploads/create')->script('XMLHttpRequest.prototype.send = function () { window.request = this; };');
            $browser->attach('#photo input[type=file]', $this->file('one.png'))
                ->waitFor('#photo [data-uploading]')
                ->assertDisabled('@save')
                ->script("document.querySelector('form').requestSubmit()");
            $browser->pause(300)->assertPresent('#photo [data-uploading]')
                ->script("window.request.onerror()");

            $browser->assertSeeIn('#photo', 'could not be uploaded')->assertVisible('#photo [data-ba-dropzone]')->assertEnabled('@save');
            $this->assertSame([], $this->submittedFiles($browser));
        });
    }

    public function test_a_form_with_uploads_is_submitted_once(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/uploads/edit')->script(<<<'JS'
                window.sent = 0;
                window.addEventListener('submit', (event) => {
                    window.sent += event.defaultPrevented ? 0 : 1;
                    event.preventDefault();
                });
                document.querySelector('form').requestSubmit();
                document.querySelector('form').requestSubmit();
                JS);
            $this->assertSame(1, $browser->script('return window.sent')[0]);

            $browser->script("window.dispatchEvent(new PageTransitionEvent('pageshow')); document.querySelector('form').requestSubmit();");
            $this->assertSame(2, $browser->script('return window.sent')[0]);
        });
    }

    public function test_the_field_works_with_a_keyboard_and_a_screen_reader(): void
    {
        $this->browse(function (Browser $browser): void {
            $focusIsIn = fn (string $selector): bool => $browser->script("return document.activeElement.matches('{$selector}, {$selector} *')")[0];
            $browser->visit('/demo/uploads/edit')->assertAttribute('#photo [data-flux-file-upload-dropzone]', 'aria-label', 'Photo: Drop a file here or click to browse');

            $this->remove($browser, 'attachments');
            $this->assertTrue($focusIsIn('#attachments [data-ba-file]'));
            $browser->assertSeeIn('#attachments [role=status]', 'Removed');

            $this->remove($browser, 'photo');
            $this->assertTrue($focusIsIn('#photo [data-ba-dropzone]'));

            $this->upload($browser, 'attachments', 'two.pdf');
            $browser->assertSeeIn('#attachments [role=status]', 'Uploaded two.pdf')
                ->click('#attachments [data-ba-file]:last-child [data-ba-file-up]')
                ->assertSeeIn('#attachments [role=status]', 'Position 1: two.pdf');
        });
    }

    public function test_other_types_and_too_many_files_are_refused(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/uploads/edit');
            $this->remove($browser, 'photo');
            $browser->attach('#photo input[type=file]', $this->file('one.pdf'))
                ->waitForTextIn('#photo', 'type of file is not allowed');
            $this->upload($browser, 'attachments', 'two.pdf');
            $browser->assertMissing('#attachments [data-ba-dropzone]')->assertSeeIn('#attachments', 'To add another file, remove one first.');

            $this->remove($browser, 'attachments');
            $browser->assertVisible('#attachments [data-ba-dropzone]');

            $this->assertSame(['attachments' => ['existing_file_3', 'new:two.pdf']], $this->submittedFiles($browser));
        });
    }

    public function test_a_file_can_be_dropped(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/uploads/create')->script(<<<'JS'
                const data = new DataTransfer();
                data.items.add(new File(['a'], 'été "1" <b>.pdf', { type: 'application/pdf' }));
                document.querySelector('#attachments [data-flux-file-upload-dropzone]').dispatchEvent(new DragEvent('drop', { bubbles: true, dataTransfer: data }));
                JS);
            $browser->waitForTextIn('#attachments', '1 B')->assertSeeIn('#attachments', 'été "1" <b>.pdf');

            $this->assertSame(['new:été %221%22 <b>.pdf'], $this->submittedFiles($browser)['attachments']);
        });
    }

    private function upload(Browser $browser, string $field, string $name): void
    {
        $browser->attach("#{$field} input[type=file]", $this->file($name))->waitForTextIn("#{$field}", $name);
        $browser->waitUsing(5, 100, fn (): bool => count($browser->elements("#{$field} [data-uploading]")) === 0);
    }

    private function remove(Browser $browser, string $field): void
    {
        $browser->click("#{$field} [data-ba-file]:first-child [data-ba-file-remove]");
    }

    private function file(string $name): string
    {
        $folder = sys_get_temp_dir().'/blue-admin-demo-uploads';
        @mkdir($folder);

        $image = imagecreatetruecolor(4, 4);
        str_ends_with($name, '.png') ? imagepng($image, "{$folder}/{$name}") : file_put_contents("{$folder}/{$name}", '%PDF-1.4 demo');

        return "{$folder}/{$name}";
    }

    /** @return array<string, string|array<int, string>> The posted values, with the name of a new file instead of its encrypted path. */
    private function submittedFiles(Browser $browser, bool $withLocked = false): array
    {
        $readable = fn (string $value): string => str_starts_with($value, 'existing_file_') || $value === ''
            ? $value
            : 'new:'.basename(Crypt::decryptString($value));

        $files = array_map(
            fn (string|array $value): string|array => is_array($value) ? array_map($readable, $value) : $readable($value),
            Arr::except($this->submit($browser), '_blueadmin_form'),
        );

        return $withLocked ? $files : Arr::except($files, 'locked');
    }
}
