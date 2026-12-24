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
            'rich text image upload' => ['POST', 'rich-text-images.store'],
            'rich text image' => ['GET', 'rich-text-images.show'],
        ];
    }

    #[DataProvider('uploadRoutes')]
    public function test_guests_cannot_use_the_upload_routes(string $method, string $route): void
    {
        $this->json($method, route($route, ['uuid' => 'x']))->assertUnauthorized();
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

    public function test_an_uploaded_rich_text_image_can_be_shown(): void
    {
        Storage::fake('local');

        $image = $this->actingAs(new User)
            ->postJson(route('rich-text-images.store'), ['file' => UploadedFile::fake()->image('logo.png')])
            ->assertCreated()
            ->json();

        $this->assertSame(route('rich-text-images.show', $image['uuid']), $image['url']);
        $this->get($image['url'])
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    /** @return array<string, array{UploadedFile}> */
    public static function otherFiles(): array
    {
        return [
            'php' => [UploadedFile::fake()->create('shell.php', 1)],
            'php with the name of an image' => [new UploadedFile(__FILE__, 'shell.png', 'image/png', test: true)],
            'svg' => [UploadedFile::fake()->createWithContent('image.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')],
        ];
    }

    #[DataProvider('otherFiles')]
    public function test_only_images_can_be_uploaded_for_rich_text(UploadedFile $file): void
    {
        Storage::fake('local');

        $this->actingAs(new User)
            ->postJson(route('rich-text-images.store'), ['file' => $file])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_an_unknown_rich_text_image_is_not_found(): void
    {
        Storage::fake('local');
        $this->actingAs(new User);

        $this->get(route('rich-text-images.show', '0b8f7a52-6f0e-4b7e-9a59-3f1f0c1d2e3f'))->assertNotFound();
        $this->get(route('rich-text-images.show', 'other'))->assertNotFound();
    }

    protected function useTenantUploadMiddleware($app): void
    {
        $app['config']->set('blue-admin.upload_middleware', ['tenant', 'auth']);
    }
}
