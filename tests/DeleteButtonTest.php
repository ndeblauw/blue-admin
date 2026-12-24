<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Illuminate\Support\Facades\Blade;

class DeleteButtonTest extends TestCase
{
    public function test_it_follows_the_flux_setting(): void
    {
        config()->set('blue-admin.flux', true);
        $this->assertStringContainsString('data-flux-button', Blade::render('<x-ba-delete-button action="/x" />'));

        config()->set('blue-admin.flux', false);
        $this->assertStringNotContainsString('data-flux-button', Blade::render('<x-ba-delete-button action="/x" />'));
    }
}
