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
                ->uncheck('#flags-1')
                ->uncheck('#flags-3')
                ->click('.choices__button')
                ->click('.choices__button');

            $this->assertEquals(Arr::except($this->edited, ['flags', 'tags']), $this->submit($browser));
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

    public function test_saving_without_flux_javascript_keeps_all_values(): void
    {
        $this->browse(function (Browser $browser): void {
            $submitted = $this->submit($browser->visit('/demo/1/edit?noflux=1'));

            $keys = ['active', 'locked_flag'];
            $this->assertEquals(Arr::only($this->edited, $keys), Arr::only($submitted, $keys));
        });
    }
}
