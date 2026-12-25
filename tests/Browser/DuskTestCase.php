<?php

namespace Ndeblauw\BlueAdmin\Tests\Browser;

use Flux\FluxServiceProvider;
use FluxPro\FluxProServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Laravel\Dusk\Browser;
use Livewire\Livewire;
use Livewire\LivewireServiceProvider;
use Ndeblauw\BlueAdmin\BlueAdminServiceProvider;
use Ndeblauw\BlueAdmin\Tests\Browser\Fixtures\DeleteList;
use Ndeblauw\BlueAdmin\Tests\Browser\Fixtures\DemoRecord;
use Ndeblauw\BlueAdmin\Tests\Browser\Fixtures\RichTextRecord;
use Ndeblauw\BlueAdmin\Tests\Browser\Fixtures\UploadRecord;
use Orchestra\Testbench\Dusk\Options;
use Orchestra\Testbench\Dusk\TestCase;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;

abstract class DuskTestCase extends TestCase
{
    protected static $baseServePort = 8117;

    public static function setUpBeforeClass(): void
    {
        Options::withoutUI();

        parent::setUpBeforeClass();
    }

    protected function setUp(): void
    {
        parent::setUp();

        @unlink($this->submittedPath());
    }

    protected function getPackageProviders($app)
    {
        return [
            FluxServiceProvider::class,
            FluxProServiceProvider::class,
            LivewireServiceProvider::class,
            MediaLibraryServiceProvider::class,
            BlueAdminServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('b', 32)));
        $app['config']->set('app.debug', true);
        $app['config']->set('session.driver', 'file');
        $app['config']->set('blue-admin.upload_middleware', []);
        $app['config']->set('filesystems.disks.local.root', sys_get_temp_dir().'/blue-admin-demo-files');
    }

    protected function defineWebRoutes($router): void
    {
        View::addNamespace('demo', __DIR__.'/views');
        Blade::anonymousComponentPath(__DIR__.'/views', 'demo');

        $router->get('demo/create', fn () => view('demo::form', ['record' => null]));
        $router->get('demo/1/edit', fn () => view('demo::form', ['record' => DemoRecord::filled()]));

        $router->get('demo/richtext', fn () => view('demo::richtext', ['record' => RichTextRecord::filled()]));

        $router->get('demo/uploads/create', fn () => view('demo::uploads', ['record' => null]));
        $router->get('demo/uploads/edit', fn () => view('demo::uploads', ['record' => new UploadRecord]));

        $router->get('demo/delete', fn () => view('demo::delete'));
        Livewire::component('demo-delete-list', DeleteList::class);
        $router->get('demo/delete-list', fn () => Blade::render('<x-demo::layout><livewire:demo-delete-list /></x-demo::layout>'));
        $router->delete('demo/{id}', function (string $id) {
            file_put_contents($this->submittedPath(), json_encode($id));

            return 'Deleted';
        });

        $router->post('demo', function (Request $request) {
            if ($request->query('fail')) {
                return back()->withInput()->withErrors(['title' => 'This title is not allowed.']);
            }

            // Laravel turns empty strings into null, so read what the browser really sent.
            $submitted = $_POST;
            unset($submitted['_token']);
            file_put_contents($this->submittedPath(), json_encode($submitted));

            return 'Saved';
        });
    }

    /** @return array<string, mixed> */
    protected function submit(Browser $browser): array
    {
        $browser->click('@save')->waitForText('Saved');

        return json_decode(file_get_contents($this->submittedPath()), true);
    }

    protected function submittedPath(): string
    {
        return sys_get_temp_dir().'/blue-admin-demo-submitted.json';
    }
}
