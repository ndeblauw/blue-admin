<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Ndeblauw\BlueAdmin\RichText\ContentComparison;
use Ndeblauw\BlueAdmin\Traits\HasRichText;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;

class RichTextCommandsTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [...parent::getPackageProviders($app), MediaLibraryServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Http::preventStrayRequests();

        Schema::create('imported_articles', function (Blueprint $table): void {
            $table->id();
            $table->boolean('is_hidden')->default(false);
            $table->text('body')->nullable();
            $table->text('body_md')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        (require __DIR__.'/../vendor/spatie/laravel-medialibrary/database/migrations/create_media_table.php.stub')->up();
    }

    public function test_every_record_is_imported_without_changing_the_rest(): void
    {
        $this->article('<h2>One</h2>');
        $this->article('<p><b>Hidden</b></p>', ['is_hidden' => true]);
        $this->article('<p>Deleted</p>', ['deleted_at' => '2020-02-02 00:00:00']);
        $this->article(null);
        $before = $this->rows();

        $this->import()->assertSuccessful();

        $this->assertSame(['## One', '**Hidden**', 'Deleted', null], $this->rows()->pluck('body_md')->all());
        $this->assertEquals(
            $before->map(fn (object $row): array => [...(array) $row, 'body_md' => null]),
            $this->rows()->map(fn (object $row): array => [...(array) $row, 'body_md' => null]),
        );
    }

    public function test_a_dry_run_writes_nothing(): void
    {
        $this->article('<p>One <img src="https://93.184.216.34/a.png"></p>');
        $before = $this->rows();

        $this->import(['--dry-run' => true, '--images' => true])->assertSuccessful();

        $this->assertEquals($before, $this->rows());
        $this->assertSame([], Storage::disk('local')->allFiles());
        Http::assertNothingSent();
    }

    public function test_filled_fields_are_only_replaced_with_force(): void
    {
        $this->article('<p>New</p>', ['body_md' => 'Old']);

        $this->import()->expectsOutputToContain('1 skipped')->assertSuccessful();
        $this->assertSame('Old', $this->rows()->sole()->body_md);

        $this->import(['--force' => true])->assertSuccessful();
        $this->assertSame('New', $this->rows()->sole()->body_md);
    }

    public function test_records_that_lose_content_are_listed(): void
    {
        $this->article('<p>Fine</p>');
        $this->article('<table><tr><td><ul><li>a</li><li>b</li></ul></td></tr></table>');

        $this->import()->expectsOutputToContain('2: list items: 2 became 0')->assertSuccessful();
    }

    public function test_images_are_downloaded_once_and_attached(): void
    {
        Http::fake(['https://93.184.216.34/a.png' => Http::response($this->png())]);
        $this->article('<figure><img src="https://93.184.216.34/a.png" alt="A"></figure><p>x <img src="https://93.184.216.34/a.png"></p>');

        $this->import(['--images' => true])->assertSuccessful();

        $article = ImportedArticle::sole();
        $media = $article->getMedia('rich-text')->sole();
        $this->assertSame("![A](media:{$media->uuid})\n\nx ![](media:{$media->uuid})", $article->body_md);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Http::assertSentCount(1);
    }

    public function test_a_server_that_asks_to_wait_is_tried_again(): void
    {
        Sleep::fake();
        Http::fake(['https://93.184.216.34/a.png' => Http::sequence()->push('', 429, ['Retry-After' => '7'])->push('', 429)->push($this->png())]);
        $this->article('<p><img src="https://93.184.216.34/a.png"></p>');

        $this->import(['--images' => true])->assertSuccessful();

        $this->assertCount(1, ImportedArticle::sole()->getMedia('rich-text'));
        Sleep::assertSequence([Sleep::for(7)->seconds(), Sleep::for(30)->seconds()]);
    }

    public function test_a_server_that_keeps_refusing_is_given_up(): void
    {
        Sleep::fake();
        Http::fake(['https://93.184.216.34/a.png' => Http::response('', 429)]);
        $this->article('<p><img src="https://93.184.216.34/a.png"></p>');

        $this->import(['--images' => true])->expectsOutputToContain('kept its address')->assertSuccessful();

        Http::assertSentCount(4);
    }

    public function test_image_data_in_the_text_is_attached(): void
    {
        $this->article('<p><img src="data:image/png;base64,'.base64_encode($this->png()).'"></p>');

        $this->import(['--images' => true])->assertSuccessful();

        $this->assertCount(1, ImportedArticle::sole()->getMedia('rich-text'));
    }

    public function test_an_image_that_cannot_be_downloaded_keeps_its_address(): void
    {
        Http::fake([
            'https://93.184.216.34/gone.png' => Http::response('', 404),
            'https://93.184.216.34/page.png' => Http::response('<html></html>'),
        ]);
        $this->article('<p><img src="https://93.184.216.34/gone.png"> <img src="https://93.184.216.34/page.png"></p>');

        $this->import(['--images' => true])
            ->expectsOutputToContain('1: image kept its address: https://93.184.216.34/gone.png')
            ->expectsOutputToContain('1: image kept its address: https://93.184.216.34/page.png')
            ->assertSuccessful();

        $this->assertSame('![](https://93.184.216.34/gone.png) ![](https://93.184.216.34/page.png)', ImportedArticle::sole()->body_md);
    }

    /** @return array<int, array{string}> */
    public static function privateAddresses(): array
    {
        return array_map(fn (string $url): array => [$url], [
            'http://127.0.0.1/a.png', 'http://localhost/a.png', 'http://10.0.0.1/a.png', 'http://169.254.169.254/a.png', 'http://[::1]/a.png', 'http://192.168.1.1/a.png', 'http://100.64.0.1/a.png', 'ftp://93.184.216.34/a.png', '/storage/a.png',
        ]);
    }

    #[DataProvider('privateAddresses')]
    public function test_private_addresses_are_not_requested(string $url): void
    {
        Http::fake();
        $this->article("<p><img src=\"{$url}\"></p>");

        $this->import(['--images' => true])->expectsOutputToContain($url)->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_a_redirect_to_a_private_address_is_not_followed(): void
    {
        Http::fake(['https://93.184.216.34/a.png' => Http::response('', 302, ['Location' => 'http://127.0.0.1/secret.png'])]);
        $this->article('<p><img src="https://93.184.216.34/a.png"></p>');

        $this->import(['--images' => true])->expectsOutputToContain('kept its address')->assertSuccessful();

        Http::assertSentCount(1);
    }

    public function test_a_redirect_to_another_image_is_followed(): void
    {
        Http::fake([
            'https://93.184.216.34/a.png' => Http::response('', 301, ['Location' => '/b.png']),
            'https://93.184.216.34/b.png' => Http::response($this->png()),
        ]);
        $this->article('<p><img src="https://93.184.216.34/a.png"></p>');

        $this->import(['--images' => true])->assertSuccessful();

        $this->assertCount(1, ImportedArticle::sole()->getMedia('rich-text'));
    }

    public function test_a_record_that_fails_is_reported_and_left_for_the_next_run(): void
    {
        Http::fake(['https://93.184.216.34/a.png' => Http::response($this->png())]);
        $this->article('<p><img src="https://93.184.216.34/a.png"></p>');
        $this->article('<p>Fine</p>');
        config()->set('media-library.path_generator', 'Missing');

        $this->import(['--images' => true])->expectsOutputToContain('1: not imported')->assertFailed();

        $this->assertSame([null, 'Fine'], $this->rows()->pluck('body_md')->all());
    }

    public function test_an_image_that_is_too_large_is_reported(): void
    {
        config()->set('media-library.max_file_size', 10);
        $this->article('<p>a <img src="data:image/png;base64,'.base64_encode($this->png()).'"></p>');

        $this->import(['--images' => true])->expectsOutputToContain('images: 1 became 0')->assertSuccessful();

        $this->assertSame('a', $this->rows()->sole()->body_md);
    }

    public function test_wrong_arguments_are_refused(): void
    {
        $this->artisan('blue-admin:import-rich-text', ['model' => 'Missing', 'from' => 'body', 'to' => 'body_md'])->assertFailed();
        $this->artisan('blue-admin:import-rich-text', ['model' => ImportedArticle::class, 'from' => 'missing', 'to' => 'body_md'])->assertFailed();
        $this->artisan('blue-admin:import-rich-text', ['model' => ImportedArticle::class, 'from' => 'body', 'to' => 'body'])->assertFailed();
        $this->artisan('blue-admin:import-rich-text', ['model' => ImportedArticle::class, 'from' => 'body_md', 'to' => 'body_md'])->assertFailed();
        $this->artisan('blue-admin:check-rich-text', ['model' => ImportedArticle::class, 'field' => 'missing'])->assertFailed();
    }

    public function test_the_check_fails_when_content_would_be_lost(): void
    {
        $this->article('<h2>One</h2>', ['body_md' => "## One\n\n![a](media:0b8f7a52-6f0e-4b7e-9a59-3f1f0c1d2e3f)"]);
        $before = $this->rows();

        $this->check('body')->assertSuccessful();
        $this->check('body_md', ['--markdown' => true])->assertSuccessful();

        $this->article('<table><tr><td><h2>Two</h2></td></tr></table>', ['is_hidden' => true]);
        $this->check('body')->expectsOutputToContain('2: h2 headings: 1 became 0')->assertFailed();
        $this->assertEquals($before->first(), $this->rows()->first());
    }

    public function test_the_comparison_names_what_is_lost(): void
    {
        $losses = (new ContentComparison)->losses(
            '<h2></h2><h2>Some text here</h2><a name="x"></a><a href="/a">a</a><img src="/a.png"><iframe src="/b"></iframe><ol><li>b</li></ol>',
            '<h3>Some text</h3><a href="/b">a</a><ul><li>b</li></ul>',
        );

        $this->assertSame([
            'text changes at "Some text here a b"', 'images: 1 became 0', 'h2 headings: 1 became 0', 'numbered lists: 1 became 0', 'embedded media: 1 became 0', 'link is gone: /a',
        ], $losses);
        $this->assertCount(1, (new ContentComparison)->losses('<p>c d</p>', '<p>cd</p>'));
        $this->assertCount(1, (new ContentComparison)->losses('<pre>c<br>d</pre>', '<pre>cd</pre>'));
        $this->assertSame([], (new ContentComparison)->losses('<p>a&nbsp;b</p>', "<h2>a\nb</h2>"));
    }

    private function import(array $options = [])
    {
        return $this->artisan('blue-admin:import-rich-text', ['model' => ImportedArticle::class, 'from' => 'body', 'to' => 'body_md', ...$options]);
    }

    private function check(string $field, array $options = [])
    {
        return $this->artisan('blue-admin:check-rich-text', ['model' => ImportedArticle::class, 'field' => $field, ...$options]);
    }

    private function article(?string $body, array $attributes = []): void
    {
        DB::table('imported_articles')->insert(['body' => $body, 'updated_at' => '2020-01-01 00:00:00', ...$attributes]);
    }

    private function rows()
    {
        return DB::table('imported_articles')->orderBy('id')->get();
    }

    private function png(): string
    {
        return UploadedFile::fake()->image('a.png')->getContent();
    }
}

class ImportedArticle extends Model implements HasMedia
{
    use HasRichText;
    use SoftDeletes;

    protected $guarded = [];

    protected array $richText = ['body_md'];

    protected static function booted(): void
    {
        static::addGlobalScope('visible', fn (Builder $query) => $query->where('is_hidden', false));
        static::saving(fn () => throw new \RuntimeException('Events should not run'));
    }

    public function getBodyAttribute(): string
    {
        return 'From an accessor';
    }
}
