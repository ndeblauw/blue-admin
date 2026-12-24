<?php

namespace Ndeblauw\BlueAdmin\Tests\Browser;

use Laravel\Dusk\Browser;

class DeleteButtonBrowserTest extends DuskTestCase
{
    public function test_a_record_is_only_deleted_after_confirmation(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/delete')
                ->click('#second [data-flux-modal-trigger] button')
                ->waitForText('Are you sure?')
                ->within('#second dialog', fn (Browser $dialog) => $dialog->press('No'))
                ->waitUntilMissing('#second dialog');

            $this->assertFileDoesNotExist($this->submittedPath());

            $browser->click('#second [data-flux-modal-trigger] button')
                ->waitForText('Are you sure?')
                ->within('#second dialog', fn (Browser $dialog) => $dialog->press('Yes'))
                ->waitForText('Deleted');

            $this->assertSame('2', json_decode(file_get_contents($this->submittedPath())));
        });
    }
}
