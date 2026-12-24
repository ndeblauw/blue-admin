<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Illuminate\Foundation\Auth\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\DataProvider;

class UploadRoutesTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('b', 32)));
    }

    /** @return array<string, array{string, string}> */
    public static function uploadRoutes(): array
    {
        return [
            'filepond upload' => ['POST', 'filepond.upload'],
            'filepond delete' => ['DELETE', 'filepond.delete'],
            'tinymce upload' => ['POST', 'tinymce.upload'],
        ];
    }

    #[DataProvider('uploadRoutes')]
    public function test_guests_cannot_use_the_upload_routes(string $method, string $route): void
    {
        $this->json($method, route($route))->assertUnauthorized();
    }

    #[DataProvider('uploadRoutes')]
    #[DefineEnvironment('useTenantUploadMiddleware')]
    public function test_the_upload_middleware_is_configurable(string $method, string $route): void
    {
        $this->assertSame(
            ['web', 'tenant', 'auth'],
            $this->app['router']->getRoutes()->getByName($route)->gatherMiddleware(),
        );
    }

    public function test_a_user_can_upload_a_file_with_filepond(): void
    {
        Storage::fake('local');

        $response = $this->actingAs(new User)
            ->post(route('filepond.upload'), ['image' => UploadedFile::fake()->create('report.pdf', 10)])
            ->assertOk();

        $this->assertFileExists(Crypt::decryptString($response->getContent()));
    }

    public function test_tinymce_ignores_the_client_filename(): void
    {
        Storage::fake('public');

        $location = $this->actingAs(new User)
            ->postJson(route('tinymce.upload'), ['file' => UploadedFile::fake()->image('logo.png')])
            ->assertOk()
            ->json('location');

        $this->assertStringStartsWith('/storage/tinymce_uploads/', $location);
        $this->assertStringNotContainsString('logo', $location);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $location));
    }

    public function test_tinymce_rejects_files_that_are_not_images(): void
    {
        Storage::fake('public');

        $this->actingAs(new User)
            ->postJson(route('tinymce.upload'), ['file' => UploadedFile::fake()->create('shell.php', 1)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    protected function useTenantUploadMiddleware($app): void
    {
        $app['config']->set('blue-admin.upload_middleware', ['tenant', 'auth']);
    }
}
