<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Ndeblauw\BlueAdmin\FormDataBinder;

class SmokeTest extends TestCase
{
    public function test_it_registers_the_package_bindings()
    {
        $this->assertInstanceOf(FormDataBinder::class, $this->app->make(FormDataBinder::class));
    }

    public function test_it_registers_package_routes_and_views()
    {
        $this->assertTrue($this->app['router']->has('filepond.upload'));
        $this->assertTrue(view()->exists('BlueAdminLivewire::index-table'));
        $this->assertTrue(view()->exists('BlueAdminGeneric::index'));
        $this->assertTrue(view()->exists('BlueAdminGeneric::flux.index_livewire'));
    }
}
