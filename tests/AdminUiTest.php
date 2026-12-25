<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

class AdminUiTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('b', 32)));
    }

    public function test_the_buttons_keep_the_classes_and_type_of_the_tag(): void
    {
        $button = Blade::render('<x-ba-button type="button" class="bg-green-500">Save</x-ba-button>');
        $link = Blade::render('<x-ba-admin-button href="/admin" class="bg-blue-500">Admin</x-ba-admin-button>');

        $this->assertStringContainsString('type="button"', $button);
        $this->assertMatchesRegularExpression('/class="[^"]* bg-green-500"/', $button);
        $this->assertStringContainsString('href="/admin"', $link);
        $this->assertMatchesRegularExpression('/class="[^"]* bg-blue-500"/', $link);
    }

    public function test_the_impersonation_banner_only_shows_while_impersonating(): void
    {
        $this->actingAs((new User)->forceFill(['id' => 1, 'name' => 'Ada <b>']));

        $this->assertSame('', trim(view('BlueAdminGeneric::loginas_banner')->render()));

        session()->put('loginas', 2);
        Route::name('stoploginas')->get('stop', fn () => null);

        $banner = view('BlueAdminGeneric::loginas_banner')->render();
        $this->assertStringContainsString('Ada &lt;b&gt;', $banner);
        $this->assertStringContainsString(url('stop'), $banner);
    }
}
