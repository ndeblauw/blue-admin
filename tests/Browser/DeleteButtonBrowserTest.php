<?php

namespace Ndeblauw\BlueAdmin\Tests\Browser;

use Laravel\Dusk\Browser;

class DeleteButtonBrowserTest extends DuskTestCase
{
    public function test_a_record_is_only_deleted_after_confirmation(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/delete')
                ->assertDontSee('Are you sure?')
                ->within('#second', fn (Browser $button) => $button
                    ->click('button[aria-label="Delete"]')
                    ->waitForText('Are you sure?')
                    ->press('No')
                    ->waitUntilMissingText('Are you sure?')
                    ->assertVisible('button[aria-label="Delete"]'));

            $this->assertFileDoesNotExist($this->submittedPath());

            $browser->within('#second', fn (Browser $button) => $button
                ->click('button[aria-label="Delete"]')
                ->waitForText('Are you sure?')
                ->press('Yes'))
                ->waitForText('Deleted');

            $this->assertSame('2', json_decode(file_get_contents($this->submittedPath())));
        });
    }

    public function test_the_right_record_is_deleted_after_livewire_reorders_the_rows(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/delete-list')
                ->press('Reverse')
                ->waitForTextIn('li:first-child', 'Record 3')
                ->within('li:first-child', fn (Browser $button) => $button
                    ->click('button[aria-label="Delete"]')
                    ->waitForText('Are you sure?')
                    ->press('Yes'))
                ->waitForText('Deleted');

            $this->assertSame('3', json_decode(file_get_contents($this->submittedPath())));
        });
    }
}
