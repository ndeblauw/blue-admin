<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Ndeblauw\BlueAdmin\FormDataBinder;
use Ndeblauw\BlueAdmin\Http\Controllers\AdminController;
use Ndeblauw\BlueAdmin\Models\BlueAdminModel;
use Ndeblauw\BlueAdmin\RichText\PendingImages;
use Ndeblauw\BlueAdmin\Traits\HasRichText;
use Ndeblauw\BlueAdmin\View\Components\Formelements\Textarea;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;

class RichTextModelTest extends TestCase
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
        $app->bind('App\\Http\\Requests\\RichArticleRequest', RichArticleRequest::class);
        $app->bind('App\\Http\\Requests\\PlainArticleRequest', RichArticleRequest::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');

        foreach (['rich_articles', 'plain_articles'] as $table) {
            Schema::create($table, function (Blueprint $table): void {
                $table->id();
                $table->string('title');
                $table->text('body')->nullable();
                $table->text('intro')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        (require __DIR__.'/../vendor/spatie/laravel-medialibrary/database/migrations/create_media_table.php.stub')->up();

        Route::post('logout', fn () => null)->name('logout');
        Route::middleware('web')->name('admin.')->prefix('admin')->group(function (): void {
            Route::resource('richarticles', RichArticleController::class);
            Route::resource('plainarticles', PlainArticleController::class);
        });

        $this->actingAs((new User)->forceFill(['id' => 1]));
    }

    public function test_storing_saves_markdown_for_the_rich_text_fields_only(): void
    {
        $this->post('/admin/richarticles', ['title' => 'A', 'body' => '<h2>Hi</h2><p>a <strong>b</strong></p>', 'notes' => '<p>c</p>'])
            ->assertSessionHasNoErrors();

        $article = RichArticle::sole();
        $this->assertSame("## Hi\n\na **b**", $article->body);
        $this->assertNull($article->intro);
        $this->assertSame('<p>c</p>', $article->notes);
        $this->assertSame("<h2>Hi</h2>\n<p>a <strong>b</strong></p>\n", $article->richText('body')->toHtml());
    }

    public function test_updating_saves_markdown_and_leaves_fields_that_were_not_submitted(): void
    {
        $article = RichArticle::create(['title' => 'A', 'body' => '*a*', 'intro' => '**b**']);

        $this->put("/admin/richarticles/{$article->id}", ['title' => 'B', 'body' => ''])->assertSessionHasNoErrors();

        $this->assertNull($article->fresh()->body);
        $this->assertSame('**b**', $article->fresh()->intro);
        $this->assertSame('B', $article->fresh()->title);
    }

    public function test_a_model_without_the_trait_keeps_its_html(): void
    {
        $this->post('/admin/plainarticles', ['title' => 'A', 'body' => '<p style="color: red">a</p>'])->assertSessionHasNoErrors();

        $this->assertSame('<p style="color: red">a</p>', PlainArticle::sole()->body);
    }

    public function test_markdown_set_in_code_is_not_converted(): void
    {
        $this->assertSame('a\*b', RichArticle::create(['title' => 'A', 'body' => 'a\*b'])->fresh()->body);
    }

    public function test_an_uploaded_image_is_attached_when_the_record_is_stored(): void
    {
        $uuid = $this->pendingImage();

        $this->post('/admin/richarticles', ['title' => 'A', 'body' => $this->imageHtml($uuid)])->assertSessionHasNoErrors();

        $article = RichArticle::sole();
        $media = $article->getMedia('rich-text')->sole();
        $this->assertSame($uuid, $media->uuid);
        $this->assertSame("![Alt](media:{$uuid} \"Caption\")", $article->body);
        $this->assertStringContainsString('src="'.$media->getUrl().'"', $article->richText('body')->toHtml());
        $this->assertNull(app(PendingImages::class)->path($uuid));
        Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
    }

    public function test_an_image_stays_until_no_field_uses_it(): void
    {
        $article = RichArticle::create(['title' => 'A']);
        $uuid = $this->attachedImage($article);
        $html = $this->imageHtml($uuid);
        $article->addMedia(UploadedFile::fake()->image('b.png'))->toMediaCollection('gallery');

        $this->put("/admin/richarticles/{$article->id}", ['title' => 'A', 'body' => $html, 'intro' => $html]);
        $this->put("/admin/richarticles/{$article->id}", ['title' => 'A', 'body' => '<p>a</p>']);
        $this->assertCount(1, $article->fresh()->getMedia('rich-text'));

        $this->put("/admin/richarticles/{$article->id}", ['title' => 'A', 'intro' => '<p>a</p>']);
        $this->assertCount(0, $article->fresh()->getMedia('rich-text'));
        $this->assertCount(1, $article->fresh()->getMedia('gallery'));
    }

    public function test_an_image_of_another_record_is_not_attached_or_shown(): void
    {
        $uuid = $this->attachedImage(RichArticle::create(['title' => 'A']));

        $this->post('/admin/richarticles', ['title' => 'B', 'body' => $this->imageHtml($uuid)]);

        $article = RichArticle::where('title', 'B')->sole();
        $this->assertStringNotContainsString('media:', $article->body);
        $this->assertCount(0, $article->getMedia('rich-text'));

        $article->update(['body' => "a\n\n![x](media:{$uuid})"]);
        $this->assertSame("<p>a</p>\n", $article->richText('body')->toHtml());
    }

    public function test_nothing_is_saved_when_an_image_cannot_be_attached(): void
    {
        $uuid = $this->pendingImage();
        config()->set('media-library.max_file_size', 1);

        $this->post('/admin/richarticles', ['title' => 'A', 'body' => $this->imageHtml($uuid)])->assertServerError();

        $this->assertSame(0, RichArticle::count());
        $this->assertNotNull(app(PendingImages::class)->path($uuid));
    }

    public function test_nothing_is_saved_without_a_media_table(): void
    {
        Schema::drop('media');

        $this->post('/admin/richarticles', ['title' => 'A', 'body' => '<p>a</p>'])->assertServerError();

        $this->assertSame(0, RichArticle::count());
    }

    public function test_an_image_that_no_longer_exists_is_refused(): void
    {
        $uuid = $this->pendingImage();
        $url = route('rich-text-images.show', $uuid);
        $form = ['title' => 'A', 'body' => "<p><img data-media=\"{$uuid}\" src=\"{$url}\"></p>"];
        $this->post('/admin/richarticles', $form)->assertSessionHasNoErrors();

        $this->post('/admin/richarticles', $form)->assertSessionHasErrors('body');

        $this->assertSame(1, RichArticle::count());

        $article = RichArticle::sole();
        $this->put("/admin/richarticles/{$article->id}", ['title' => 'A', 'body' => '<p>a</p>'])->assertSessionHasNoErrors();
        $this->put("/admin/richarticles/{$article->id}", ['title' => 'A', 'body' => $this->imageHtml($uuid)])->assertSessionHasErrors('body');
    }

    public function test_an_older_copy_of_the_record_does_not_delete_newer_images(): void
    {
        $article = RichArticle::create(['title' => 'A', 'body' => 'old', 'intro' => 'old']);
        $uuid = $this->attachedImage($article);
        RichArticle::sole()->update(['body' => "![x](<media:{$uuid}>)"]);

        $article->syncRichTextMedia();

        $this->assertCount(1, $article->fresh()->getMedia('rich-text'));
    }

    public function test_images_are_not_deleted_when_saving_fails(): void
    {
        $article = RichArticle::create(['title' => 'A']);
        $this->attachedImage($article);
        RichArticle::updating(fn () => throw new \RuntimeException('Failed'));

        $this->put("/admin/richarticles/{$article->id}", ['title' => 'B', 'body' => '<p>a</p>'])->assertServerError();

        $this->assertCount(1, $article->fresh()->getMedia('rich-text'));
    }

    public function test_images_are_not_deleted_when_the_model_was_loaded_without_its_fields(): void
    {
        $article = RichArticle::create(['title' => 'A']);
        $uuid = $this->attachedImage($article);
        $article->update(['body' => "![](media:{$uuid})"]);

        RichArticle::query()->select('id', 'title')->sole()->syncRichTextMedia();

        $this->assertCount(1, $article->fresh()->getMedia('rich-text'));
    }

    public function test_the_field_edits_html_and_refills_with_what_was_submitted(): void
    {
        $article = RichArticle::create(['title' => 'A', 'body' => '**a**', 'notes' => '**a**']);

        $this->assertSame(["<p><strong>a</strong></p>\n", true], $this->field($article, 'body'));
        $this->assertSame(['**a**', false], $this->field($article, 'notes'));

        session()->flashInput(['body' => '<p>submitted</p>']);
        request()->setLaravelSession(session()->driver());
        $this->assertSame(['<p>submitted</p>', true], $this->field($article, 'body'));
    }

    public function test_the_create_form_knows_which_fields_store_markdown(): void
    {
        Blade::component('rich-article-probe', RichArticleProbe::class);
        view()->addLocation(__DIR__.'/views');

        $this->get('/admin/richarticles/create')->assertOk()->assertSee('body:markdown')->assertSee('notes:html');
    }

    /** @return array{string, bool} */
    private function field(RichArticle $article, string $name): array
    {
        app(FormDataBinder::class)->bind($article);
        $field = new Textarea(name: $name, rte: true);
        $result = [$field->editorValue(), $field->storesMarkdown()];
        app(FormDataBinder::class)->pop();

        return $result;
    }

    private function pendingImage(): string
    {
        return app(PendingImages::class)->store(UploadedFile::fake()->image('My photo.png'));
    }

    private function attachedImage(RichArticle $article): string
    {
        return $article->addMedia(UploadedFile::fake()->image('a.png'))->toMediaCollection('rich-text')->uuid;
    }

    private function imageHtml(string $uuid): string
    {
        return "<figure><img data-media=\"{$uuid}\" src=\"/x.png\" alt=\"Alt\"><figcaption>Caption</figcaption></figure>";
    }
}

class RichArticle extends Model implements HasMedia
{
    use HasRichText;
    use InteractsWithMedia;

    protected $guarded = [];

    protected array $richText = ['body', 'intro'];
}

class PlainArticle extends Model
{
    protected $guarded = [];
}

class RichArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['title' => ['required'], 'body' => ['nullable', 'string'], 'intro' => ['nullable', 'string'], 'notes' => ['nullable', 'string']];
    }
}

class RichArticleConfig extends BlueAdminModel
{
    public $CLASS = RichArticle::class;

    public $name_to_use = 'Articles';
}

class PlainArticleConfig extends BlueAdminModel
{
    public $CLASS = PlainArticle::class;

    public $name_to_use = 'Articles';
}

class RichArticleController extends AdminController
{
    public const CONFIG = RichArticleConfig::class;
}

class PlainArticleController extends AdminController
{
    public const CONFIG = PlainArticleConfig::class;
}

class RichArticleProbe extends Textarea
{
    public function render(): string
    {
        return $this->name.':'.($this->storesMarkdown() ? 'markdown' : 'html');
    }
}
