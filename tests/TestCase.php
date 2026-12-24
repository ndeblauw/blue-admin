<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Flux\FluxServiceProvider;
use FluxPro\FluxProServiceProvider;
use Livewire\LivewireServiceProvider;
use Ndeblauw\BlueAdmin\BlueAdminServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [
            FluxServiceProvider::class,
            FluxProServiceProvider::class,
            LivewireServiceProvider::class,
            BlueAdminServiceProvider::class,
        ];
    }
}
