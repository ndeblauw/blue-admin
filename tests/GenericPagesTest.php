<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Dom\HTMLDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Ndeblauw\BlueAdmin\Http\Controllers\AdminController;
use Ndeblauw\BlueAdmin\Models\BlueAdminModel;
use PHPUnit\Framework\Attributes\TestWith;

class GenericPagesTest extends TestCase
{
    use InteractsWithHtml;

    private GenericRecord $record;

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('b', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        View::addLocation(__DIR__.'/views');

        Schema::create('generic_records', function (Blueprint $table): void {
            $table->id();
            $table->string('headline');
            $table->string('stage')->nullable();
            $table->json('meta')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Route::middleware('web')->group(function (): void {
            Route::post('logout', fn () => null)->name('logout');
            Route::resource('admin/genericrecords', GenericRecordController::class, ['as' => 'admin']);
        });

        $this->record = GenericRecord::create([
            'headline' => 'First <b>record</b>',
            'stage' => GenericStage::Draft,
            'meta' => ['size' => 'a/b'],
        ]);
    }

    public function test_the_create_page_has_one_submit_button_and_a_cancel_link(): void
    {
        $html = $this->visit(route('admin.genericrecords.create'));

        $this->assertFormButtons($html);
        $this->assertSame(route('admin.genericrecords.store'), $html->querySelector('[data-flux-main] form')->getAttribute('action'));
        $this->assertNotNull($html->querySelector('[data-flux-main] form input[name="title"]'));
        $this->assertNull($html->querySelector('[data-flux-main] form input[name="_method"]'));
    }

    public function test_the_edit_page_submits_with_put(): void
    {
        $html = $this->visit(route('admin.genericrecords.edit', $this->record));

        $this->assertFormButtons($html);
        $this->assertSame(route('admin.genericrecords.update', $this->record), $html->querySelector('[data-flux-main] form')->getAttribute('action'));
        $this->assertSame('PUT', $html->querySelector('[data-flux-main] form input[name="_method"]')->getAttribute('value'));
    }

    public function test_the_show_page_lists_all_attributes(): void
    {
        $this->actingAs(new User);

        $html = $this->visit(route('admin.genericrecords.show', $this->record));

        $this->assertStringContainsString('First <b>record</b>', $html->querySelector('h1')->textContent);
        $this->assertSame(['Id', 'Headline', 'Stage', 'Meta', 'Active'], $this->texts($html, 'dl dt'));
        $this->assertSame(['1', 'First <b>record</b>', 'draft', '{"size":"a/b"}', 'Yes'], $this->texts($html, 'dl dd'));
        $this->assertNotNull($html->querySelector('a[href="'.route('admin.genericrecords.edit', $this->record).'"]'));
        $this->assertNotNull($html->querySelector('dialog form[action="'.route('admin.genericrecords.destroy', $this->record).'"]'));
        $this->assertStringNotContainsString('Impersonate', $html->body->textContent);
    }

    #[TestWith([true, true])]
    #[TestWith([false, false])]
    public function test_only_admins_can_impersonate_a_user(bool $isAdmin, bool $visible): void
    {
        config()->set('auth.providers.users.model', GenericRecord::class);
        Route::get('users/{user}/login-as', fn () => null)->name('loginas');
        Route::getRoutes()->refreshNameLookups();
        $this->actingAs(new GenericAdmin(['admin' => $isAdmin]));

        $html = $this->visit(route('admin.genericrecords.show', $this->record));

        $this->assertSame($visible, $html->querySelector('a[href$="/login-as"]') !== null);
    }

    #[TestWith(['create'])]
    #[TestWith(['edit'])]
    #[TestWith(['show'])]
    #[TestWith(['index_livewire'])]
    public function test_deprecated_view_names_still_render(string $name): void
    {
        Route::middleware('web')->get('deprecated', fn () => view("BlueAdminGeneric::flux.{$name}", [
            'config' => new GenericRecordConfig,
            'model' => $this->record,
            'attributesToShow' => ['headline'],
        ]));

        $this->assertNotEmpty($this->texts($this->visit('deprecated'), 'h1'));
    }

    public function test_the_deprecated_index_only_shows_the_given_models(): void
    {
        GenericRecord::create(['headline' => 'Second record']);

        $html = view('BlueAdminGeneric::flux.index', [
            'config' => new GenericRecordConfig,
            'models' => collect([$this->record]),
        ])->render();

        $this->assertStringContainsString('First', $html);
        $this->assertStringNotContainsString('Second record', $html);
    }

    private function assertFormButtons(HTMLDocument $html): void
    {
        $this->assertCount(1, $html->querySelectorAll('#formButton'));
        $this->assertSame('submit', $html->querySelector('form button#formButton')->getAttribute('type'));
        $this->assertCount(1, $html->querySelectorAll('#formButtonHelpText'));
        $this->assertNotNull($html->querySelector('[data-flux-main] form input[name="_blueadmin_form"]'));
        $this->assertNotNull($html->querySelector('[data-flux-main] form a[href="'.route('admin.genericrecords.index').'"]'));
    }

    private function visit(string $url): HTMLDocument
    {
        return $this->html($this->withSession(['blueadmin.returnpath' => null])->get($url)->assertOk()->getContent());
    }
}

enum GenericStage: string
{
    case Draft = 'draft';
}

class GenericRecord extends Model
{
    protected $guarded = [];

    protected $casts = [
        'stage' => GenericStage::class,
        'meta' => 'array',
        'active' => 'boolean',
    ];
}

class GenericAdmin extends User
{
    protected $guarded = [];

    public function isAdmin(): bool
    {
        return $this->admin;
    }
}

class GenericRecordConfig extends BlueAdminModel
{
    public $CLASS = GenericRecord::class;

    public $name_to_use = 'Records';

    public $title_field = 'headline';
}

class GenericRecordController extends AdminController
{
    public const CONFIG = GenericRecordConfig::class;
}
