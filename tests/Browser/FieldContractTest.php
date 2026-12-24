<?php

namespace Ndeblauw\BlueAdmin\Tests\Browser;

use Illuminate\Support\Arr;
use Laravel\Dusk\Browser;

class FieldContractTest extends DuskTestCase
{
    /** @var array<string, mixed> */
    private array $edited = [
        'title' => 'Horizon "Europe" & más',
        'summary' => "Line 1\r\nLine 2",
        'active' => '1',
        'status' => '2',
        'owner' => '3',
        'category_id' => '1',
        'kind' => '2',
        'flags' => ['1', '3'],
        'tags' => ['1', '3'],
        'day' => '2027-01-31',
        'hour' => '09:30',
        'starts_at' => '2027-01-31T09:30',
        'token_id' => '42',
        'locked_flag' => '1',
        'locked_tags' => ['1', '3'],
    ];

    public function test_saving_an_existing_record_without_changes_submits_its_values(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->assertEquals($this->edited, $this->submit($browser->visit('/demo/1/edit')));
        });
    }

    public function test_an_empty_create_form_submits_empty_values(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->assertEquals([
                'title' => '',
                'summary' => '',
                'active' => '0',
                'status' => '',
                'owner' => '',
                'category_id' => '',
                'day' => '',
                'hour' => '',
                'starts_at' => '',
                'token_id' => '',
                'locked_flag' => '0',
            ], $this->submit($browser->visit('/demo/create')));
        });
    }

    public function test_clearing_tags_and_flags_submits_no_values_for_them(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/1/edit')
                ->click('#flags-1')
                ->click('#flags-3')
                ->click('#tags ui-selected-remove')
                ->click('#tags ui-selected-remove');

            $this->assertEquals(Arr::except($this->edited, ['flags', 'tags']), $this->submit($browser));
        });
    }

    public function test_choosing_a_tag_and_an_owner_submits_them(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/create')
                ->click('#tags ui-pillbox-trigger')
                ->waitFor('#tags [popover] input')
                ->type('#tags [popover] input', 'Tw')
                ->click('#tags ui-option[value="2"]')
                ->keys('#tags [popover] input', '{escape}')
                ->click('#owner button')
                ->waitFor('#owner [popover] input')
                ->type('#owner [popover] input', 'Thr')
                ->click('#owner ui-option[value="3"]');

            $submitted = $this->submit($browser);
            $this->assertEquals(['2'], $submitted['tags']);
            $this->assertSame('3', $submitted['owner']);
        });
    }

    public function test_switching_a_boolean_off_submits_zero(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/1/edit')->click('#active');

            $this->assertEquals(['active' => '0'] + $this->edited, $this->submit($browser));
        });
    }

    public function test_values_come_back_after_a_validation_error(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/1/edit?fail=1')
                ->click('@save')
                ->waitForText('This title is not allowed.');

            $this->assertEquals($this->edited, $this->submit($browser));
        });
    }

    public function test_date_fields_are_flux_pickers(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/1/edit')
                ->assertPresent('ui-date-picker#day')
                ->assertPresent('ui-time-picker#hour')
                ->assertPresent('ui-datetime-picker#starts_at');
        });
    }

    public function test_any_minute_can_be_typed(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/1/edit')
                ->click('#hour [data-flux-minute-input]')
                ->keys('#hour [data-flux-minute-input]', '{numpad3}', '{numpad7}')
                ->tap(fn (Browser $browser) => $browser->script("document.querySelector('#starts_at button').click()"))
                ->waitFor('#starts_at dialog [data-flux-minute-input]')
                ->click('#starts_at dialog [data-flux-minute-input]')
                ->keys('#starts_at dialog [data-flux-minute-input]', '{numpad4}', '{numpad1}')
                ->click('#starts_at [data-flux-datetime-picker-select]');

            $this->assertEquals(['hour' => '09:37', 'starts_at' => '2027-01-31T09:41'] + $this->edited, $this->submit($browser));
        });
    }

    public function test_clearing_dates_submits_empty_strings(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/demo/1/edit')
                ->click('#day [aria-label^="Clear"]')
                ->click('#hour [aria-label^="Clear"]')
                ->click('#starts_at [aria-label^="Clear"]');

            $this->assertEquals(['day' => '', 'hour' => '', 'starts_at' => ''] + $this->edited, $this->submit($browser));
        });
    }

    public function test_saving_without_flux_javascript_keeps_all_values(): void
    {
        $this->browse(function (Browser $browser): void {
            $submitted = $this->submit($browser->visit('/demo/1/edit?noflux=1'));

            $keys = ['active', 'locked_flag', 'flags', 'tags', 'locked_tags', 'day', 'hour', 'starts_at'];
            $this->assertEquals(Arr::only($this->edited, $keys), Arr::only($submitted, $keys));
        });
    }
}
