<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\TransactionCommitting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Ndeblauw\BlueAdmin\Exceptions\InvalidPathException;
use Ndeblauw\BlueAdmin\Http\Controllers\AdminController;
use Ndeblauw\BlueAdmin\Models\BlueAdminModel;
use Ndeblauw\BlueAdmin\Models\Filepond;
use Ndeblauw\BlueAdmin\Uploads\PendingFiles;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;
use Spatie\MediaLibrary\ResponsiveImages\Jobs\GenerateResponsiveImagesJob;

class MediaFilesTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [...parent::getPackageProviders($app), MediaLibraryServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('b', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:']);
        $app->bind('App\\Http\\Requests\\FileArticleRequest', FileArticleRequest::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        Schema::create('file_articles', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->timestamps();
        });

        (require __DIR__.'/../vendor/spatie/laravel-medialibrary/database/migrations/create_media_table.php.stub')->up();

        Route::middleware('web')->name('admin.')->prefix('admin')->group(fn () => Route::resource('filearticles', FileArticleController::class));

        $this->actingAs((new User)->forceFill(['id' => 1]));
    }

    public function test_the_published_disk_and_path_are_used(): void
    {
        Storage::fake('uploads');
        config()->set('blue-admin.filepond_temporary_files_disk', 'uploads');
        config()->set('blue-admin.filepond_temporary_files_path', 'waiting');

        $value = $this->post(route('filepond.upload'), ['photo' => UploadedFile::fake()->create('a.pdf', 1)])->assertOk()->getContent();

        $this->assertCount(1, Storage::disk('uploads')->allFiles('waiting'));
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame('a.pdf', basename(app(PendingFiles::class)->path($value)));
    }

    public function test_a_file_that_the_media_library_refuses_is_not_uploaded(): void
    {
        config()->set('media-library.max_file_size', 1024);

        $this->post(route('filepond.upload'), ['photo' => UploadedFile::fake()->create('a.pdf', 2)])->assertUnprocessable();

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_new_files_are_attached_on_create_and_update(): void
    {
        $this->post('/admin/filearticles', ['title' => 'A', 'photo' => $this->pending('a.png'), 'attachments' => [$this->pending('b.pdf'), $this->pending('c.pdf')]])
            ->assertSessionHasNoErrors();

        $article = FileArticle::sole();
        $this->assertSame(['a.png'], $this->files($article, 'photo'));
        $this->assertSame(['b.pdf', 'c.pdf'], $this->files($article, 'attachments'));

        $this->put("/admin/filearticles/{$article->id}", ['title' => 'A', 'photo' => $this->pending('d.png'), 'attachments' => [...$this->stored($article, 'attachments'), $this->pending('e.pdf')]])
            ->assertSessionHasNoErrors();

        $this->assertSame(['d.png'], $this->files($article, 'photo'));
        $this->assertSame(['b.pdf', 'c.pdf', 'e.pdf'], $this->files($article, 'attachments'));
    }

    public function test_removed_files_are_deleted_and_the_order_is_stored(): void
    {
        $article = $this->article();
        [$first, $second, $third] = $this->stored($article, 'attachments');
        $path = $article->getMedia('attachments')[1]->getPathRelativeToRoot();

        $this->put("/admin/filearticles/{$article->id}", ['title' => 'A', 'attachments' => [$third, $this->pending('new.pdf'), $first]]);

        $this->assertSame(['three.pdf', 'new.pdf', 'one.pdf'], $this->files($article, 'attachments'));
        Storage::disk('public')->assertMissing($path);
    }

    public function test_an_empty_value_means_no_files(): void
    {
        $article = $this->article();

        $this->put("/admin/filearticles/{$article->id}", ['title' => 'A', 'photo' => '', 'attachments' => ['']])->assertSessionHasNoErrors();

        $this->assertSame([], $this->files($article, 'attachments'));
    }

    public function test_files_of_another_record_are_ignored(): void
    {
        $other = $this->article();
        $before = $other->getMedia('attachments')->pluck('order_column', 'id')->all();
        $article = FileArticle::create(['title' => 'B']);

        $this->put("/admin/filearticles/{$article->id}", ['title' => 'B', 'attachments' => array_reverse($this->stored($other, 'attachments'))])
            ->assertSessionHasNoErrors();

        $this->assertSame([], $this->files($article, 'attachments'));
        $this->assertSame($before, $other->fresh()->getMedia('attachments')->pluck('order_column', 'id')->all());
    }

    /** @return array<string, array{string}> */
    public static function wrongUploads(): array
    {
        return ['changed' => ['changed'], 'outside the folder' => ['outside'], 'next to the folder' => ['sibling'], 'missing' => ['missing']];
    }

    #[DataProvider('wrongUploads')]
    public function test_a_changed_or_missing_upload_gives_a_validation_error(string $case): void
    {
        Storage::disk('local')->put('secret.txt', 'secret');
        Storage::disk('local')->put('filepond-other/secret.txt', 'secret');
        $value = match ($case) {
            'changed' => 'x'.$this->pending('a.pdf'),
            'outside' => Crypt::encryptString(Storage::disk('local')->path('filepond/../secret.txt')),
            'sibling' => Crypt::encryptString(Storage::disk('local')->path('filepond-other/secret.txt')),
            'missing' => tap($this->pending('a.pdf'), fn () => Storage::disk('local')->deleteDirectory('filepond')),
        };

        $this->post('/admin/filearticles', ['title' => 'A', 'attachments' => [$value]])->assertSessionHasErrors('attachments');

        $this->assertDatabaseCount('file_articles', 0);
    }

    public function test_nothing_is_saved_or_deleted_when_a_file_is_refused(): void
    {
        $article = $this->article();
        $refused = $this->pending('refused.txt');

        $this->put("/admin/filearticles/{$article->id}", ['title' => 'B', 'cover' => $this->pending('new.png'), 'attachments' => [$refused]])
            ->assertSessionHasErrors('attachments');

        $this->assertSame('A', $article->fresh()->title);
        $this->assertSame(['one.pdf', 'two.pdf', 'three.pdf'], $this->files($article, 'attachments'));
        $this->assertFileExists($article->fresh()->getFirstMediaPath('cover'));
        $this->assertNotNull(app(PendingFiles::class)->path($refused));
    }

    public function test_a_collection_with_a_limit_keeps_the_files_of_the_form(): void
    {
        $article = $this->articleWithGallery();
        [$first, $second] = $this->stored($article, 'gallery');

        $this->put("/admin/filearticles/{$article->id}", ['title' => 'A', 'gallery' => [$this->pending('four.pdf'), $second, $first]])->assertSessionHasNoErrors();

        $this->assertSame(['four.pdf', 'two.pdf', 'one.pdf'], $this->files($article, 'gallery'));
    }

    public function test_more_files_than_the_limit_of_the_collection_are_refused(): void
    {
        $article = $this->articleWithGallery();

        $this->put("/admin/filearticles/{$article->id}", ['title' => 'B', 'gallery' => [...$this->stored($article, 'gallery'), $this->pending('four.pdf')]])
            ->assertSessionHasErrors(['gallery' => 'Add at most 3 files.']);

        $this->assertSame('A', $article->fresh()->title);
        $this->assertSame(['one.pdf', 'two.pdf', 'three.pdf'], $this->files($article, 'gallery'));
    }

    public function test_a_refused_file_leaves_no_trace_in_collections_with_a_limit(): void
    {
        $article = $this->articleWithGallery();
        $files = Storage::disk('public')->allFiles();

        $this->put("/admin/filearticles/{$article->id}", [
            'title' => 'B',
            'cover' => $this->pending('new.png'),
            'gallery' => [$this->stored($article, 'gallery')[2], $this->pending('four.pdf'), $this->pending('refused.txt')],
        ])->assertSessionHasErrors('gallery');

        $this->assertSame($files, Storage::disk('public')->allFiles());
        $this->assertSame(['cover.png'], $this->files($article, 'cover'));
    }

    public function test_a_damaged_image_gives_a_validation_error(): void
    {
        $damaged = app(PendingFiles::class)->store(UploadedFile::fake()->createWithContent('damaged.png', "\x89PNG\r\n\x1a\n\0\0\0\rIHDRbroken"));

        $this->post('/admin/filearticles', ['title' => 'A', 'converted' => $damaged])->assertSessionHasErrors('converted');

        $this->assertDatabaseCount('file_articles', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_responsive_images_are_made_after_the_transaction(): void
    {
        Queue::fake();
        $pushedDuringTransaction = null;
        $this->app['events']->listen(TransactionCommitting::class, function () use (&$pushedDuringTransaction): void {
            $pushedDuringTransaction ??= Queue::pushed(GenerateResponsiveImagesJob::class)->count();
        });

        $this->post('/admin/filearticles', ['title' => 'A', 'responsive' => $this->pending('a.png')])->assertSessionHasNoErrors();

        $this->assertSame(0, $pushedDuringTransaction);
        Queue::assertPushed(GenerateResponsiveImagesJob::class, 1);
    }

    public function test_a_nested_value_gives_a_validation_error(): void
    {
        $this->post('/admin/filearticles', ['title' => 'A', 'gallery' => [['x' => 'y']]])->assertSessionHasErrors('gallery');

        $this->withOldInput(['_blueadmin_form' => '1', 'gallery' => [['x' => 'y']]]);
        $this->assertStringNotContainsString('type="hidden"', $this->field($this->article(), '<x-ba-mediafile name="gallery" multiple />'));
    }

    public function test_an_upload_that_cannot_be_stored_fails(): void
    {
        $file = UploadedFile::fake()->createWithContent('a.txt', 'x');

        $this->post(route('filepond.upload'), ['file' => new UploadedFile($file->getPathname(), 'a.'.str_repeat('x', 300), test: true)])->assertServerError();
    }

    public function test_no_path_is_accepted_when_the_upload_folder_is_missing(): void
    {
        Storage::disk('local')->put('secret.txt', 'secret');

        $this->assertNull(app(PendingFiles::class)->path(Crypt::encryptString(Storage::disk('local')->path('secret.txt'))));
    }

    public function test_temporary_files_are_removed_after_saving(): void
    {
        $this->post('/admin/filearticles', ['title' => 'A', 'attachments' => [$this->pending('a.pdf')]]);

        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame([], Storage::disk('local')->allDirectories('filepond'));
    }

    public function test_the_filepond_class_still_works_for_custom_controllers(): void
    {
        $value = $this->pending('a.pdf');
        $filepond = app(Filepond::class);

        $path = $filepond->getPathFromServerId($value);
        $this->assertFileExists($path);
        $this->assertSame($path, $filepond->getPathFromServerId($filepond->getServerIdFromPath($path)));

        $this->expectException(InvalidPathException::class);
        $filepond->getPathFromServerId($filepond->getServerIdFromPath('/etc/hosts'));
    }

    public function test_the_field_shows_stored_files_and_posts_them_without_javascript(): void
    {
        $article = $this->article();
        [$first] = $this->stored($article, 'attachments');

        $attachments = $this->field($article, '<x-ba-mediafile name="attachments" multiple />');
        $this->assertStringContainsString("<input type=\"hidden\" name=\"attachments[]\" value=\"{$first}\">", $attachments);
        $this->assertStringContainsString('one.pdf', $attachments);

        $cover = $this->field($article, '<x-ba-mediafile name="cover" />');
        $this->assertStringContainsString('src="'.$article->getFirstMediaUrl('cover').'"', $cover);
        $this->assertStringContainsString('name="cover"', $cover);
    }

    public function test_the_field_comes_back_with_the_submitted_files(): void
    {
        $article = $this->article();
        $pending = $this->pending('new "file".pdf');
        $this->withOldInput(['_blueadmin_form' => '1', 'attachments' => [$pending, $this->stored($article, 'attachments')[2], 'changed']]);

        $html = $this->field($article, '<x-ba-mediafile name="attachments" multiple />');
        $this->assertStringContainsString("value=\"{$pending}\"", $html);
        $this->assertStringContainsString('new &quot;file&quot;.pdf', $html);
        $this->assertStringContainsString('three.pdf', $html);
        $this->assertStringNotContainsString('one.pdf', $html);
        $this->assertStringContainsString('no longer available', $html);

        $this->assertStringNotContainsString('existing_file_', $this->field($article, '<x-ba-mediafile name="cover" />'));
    }

    private function field(FileArticle $article, string $tag): string
    {
        View::share('errors', new ViewErrorBag);

        return Blade::render("@bind(\$article) {$tag} @endbind", ['article' => $article]);
    }

    /** @param array<string, mixed> $input */
    private function withOldInput(array $input): void
    {
        $this->app['request']->setLaravelSession($this->app['session.store']);
        $this->app['session.store']->put('_old_input', $input);
    }

    private function article(): FileArticle
    {
        $article = FileArticle::create(['title' => 'A']);
        $article->addMedia(UploadedFile::fake()->image('cover.png'))->toMediaCollection('cover');

        foreach (['one', 'two', 'three'] as $name) {
            $article->addMediaFromString('%PDF-1.4 demo')->usingFileName("{$name}.pdf")->toMediaCollection('attachments');
        }

        return $article->fresh();
    }

    private function articleWithGallery(): FileArticle
    {
        $article = $this->article();

        foreach (['one', 'two', 'three'] as $name) {
            $article->addMediaFromString('%PDF-1.4 demo')->usingFileName("{$name}.pdf")->toMediaCollection('gallery');
        }

        return $article->fresh();
    }

    private function pending(string $name): string
    {
        $file = str_ends_with($name, '.png')
            ? UploadedFile::fake()->image($name)
            : UploadedFile::fake()->createWithContent($name, str_ends_with($name, '.pdf') ? '%PDF-1.4 demo' : 'text');

        return app(PendingFiles::class)->store($file);
    }

    /** @return array<int, string> */
    private function stored(FileArticle $article, string $collection): array
    {
        return $article->fresh()->getMedia($collection)->map(fn ($media): string => "existing_file_{$media->id}")->all();
    }

    /** @return array<int, string> */
    private function files(FileArticle $article, string $collection): array
    {
        return $article->fresh()->getMedia($collection)->pluck('file_name')->all();
    }
}

class FileArticle extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $guarded = [];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
        $this->addMediaCollection('attachments')->acceptsMimeTypes(['application/pdf']);
        $this->addMediaCollection('gallery')->onlyKeepLatest(3)->acceptsMimeTypes(['application/pdf']);
        $this->addMediaCollection('responsive')->withResponsiveImages();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('small')->performOnCollections('converted')->width(10)->nonQueued();
    }
}

class FileArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'title' => ['required'],
            'cover' => ['nullable', 'string'],
            'photo' => ['nullable', 'string'],
            'converted' => ['nullable', 'string'],
            'responsive' => ['nullable', 'string'],
            'gallery' => ['nullable', 'array'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['nullable', 'string'],
        ];
    }
}

class FileArticleConfig extends BlueAdminModel
{
    public $CLASS = FileArticle::class;

    public $name_to_use = 'Articles';

    public $filepond = ['cover', 'photo', 'attachments', 'gallery', 'converted', 'responsive'];
}

class FileArticleController extends AdminController
{
    public const CONFIG = FileArticleConfig::class;
}
