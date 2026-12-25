<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Dom\HTMLDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Ndeblauw\BlueAdmin\Http\Controllers\AdminController;
use Ndeblauw\BlueAdmin\Models\BlueAdminModel;
use PHPUnit\Framework\Attributes\DataProvider;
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

    public function test_the_edit_page_has_the_name_of_the_record_as_title(): void
    {
        $html = $this->visit(route('admin.genericrecords.edit', $this->record));

        $this->assertSame(['First <b>record</b>'], $this->texts($html, 'h1'));
        $this->assertSame('Edit ID 1', $this->squish($html, '[data-record-key]'));
        $this->assertStringContainsString('Edit First <b>record</b>', $html->title);
    }

    public function test_the_create_page_names_the_new_record(): void
    {
        Route::middleware('web')->get('keyed', fn () => view('BlueAdminGeneric::create', ['config' => new KeyedRecordConfig]));

        $html = $this->visit('keyed');

        $this->assertSame(['New NCP record'], $this->texts($html, 'h1'));
        $this->assertStringContainsString('New NCP record', $html->title);
    }

    public function test_the_create_page_without_a_singular_name_uses_the_plural_name(): void
    {
        $html = $this->visit(route('admin.genericrecords.create'));

        $this->assertSame(['Create Records'], $this->texts($html, 'h1'));
    }

    public function test_the_show_page_lists_all_attributes(): void
    {
        $this->actingAs(new User);

        $html = $this->visit(route('admin.genericrecords.show', $this->record));

        $this->assertSame('First <b>record</b>', $this->squish($html, 'h1'));
        $this->assertSame('First <b>record</b>', $html->querySelector('h1')->getAttribute('title'));
        $this->assertStringContainsString('Details for First <b>record</b>', $html->title);
        $this->assertSame(['Headline', 'Stage', 'Meta', 'Active'], $this->texts($html, 'dl dt'));
        $this->assertSame(['First <b>record</b>', 'draft', '{"size":"a/b"}', 'Yes'], $this->texts($html, 'dl dd'));
        $this->assertNotNull($html->querySelector('a[href="'.route('admin.genericrecords.edit', $this->record).'"]'));
        $this->assertNotNull($html->querySelector('form[action="'.route('admin.genericrecords.destroy', $this->record).'"]'));
        $this->assertStringNotContainsString('Impersonate', $html->body->textContent);
    }

    public function test_the_show_page_has_the_key_above_the_title_and_the_dates_in_the_footer(): void
    {
        $this->travelTo('2026-04-20 14:07:20');
        $this->record->forceFill(['created_at' => null, 'updated_at' => '2020-04-20 14:07:20'])->save();

        $html = $this->visit(route('admin.genericrecords.show', $this->record));

        $this->assertSame('ID 1', $this->squish($html, '[data-record-key] button'));
        $this->assertSame('1', $html->querySelector('[data-record-key] button[aria-label="Copy ID"]')->getAttribute('data-copy'));
        $this->assertSame(
            route('admin.genericrecords.show', $this->record),
            $html->querySelector('[data-record-key] button[aria-label="Copy link"]')->getAttribute('data-copy'),
        );
        $this->assertSame('Last updated 2020-04-20 14:07 6 years ago', $this->squish($html, '[data-record-date="updated_at"]'));
        $this->assertSame('Created Not recorded', $this->squish($html, '[data-record-date="created_at"]'));
    }

    public function test_a_chosen_key_stays_in_the_list_and_a_model_without_timestamps_has_no_dates(): void
    {
        $this->record->timestamps = false;

        $html = $this->html(view('BlueAdminGeneric::show', [
            'config' => new KeyedRecordConfig,
            'model' => $this->record,
            'attributesToShow' => ['id', 'headline'],
        ])->render());

        $this->assertSame(['Id', 'Headline'], $this->texts($html, 'dl dt'));
        $this->assertNull($html->querySelector('[data-record-date]'));
    }

    public function test_the_show_page_leaves_out_hidden_attributes(): void
    {
        Route::middleware('web')->group(function (): void {
            Route::resource('admin/hiddenstagerecords', HiddenStageRecordController::class, ['as' => 'admin']);
            Route::get('chosen/{id}', [ChosenStageRecordController::class, 'show']);
        });

        $this->assertSame(['Headline', 'Meta', 'Active'], $this->texts($this->visit('admin/hiddenstagerecords/1'), 'dl dt'));
        $this->assertSame(['Headline', 'Stage'], $this->texts($this->visit('chosen/1'), 'dl dt'));
    }

    /** @return array<string, array{?string, string}> */
    public static function returnPaths(): array
    {
        return [
            'opened directly' => [null, '/admin/genericrecords'],
            'from the index' => ['http://localhost/admin/genericrecords?search=a&page=2', '/admin/genericrecords?search=a&page=2'],
            'from another page of the app' => ['http://localhost/reports', '/reports'],
            'from the login page' => ['http://localhost/login', '/admin/genericrecords'],
            'from another site' => ['https://example.com/page', '/admin/genericrecords'],
        ];
    }

    #[DataProvider('returnPaths')]
    public function test_saving_returns_to_the_page_before_the_form(?string $referer, string $expected): void
    {
        Route::get('login', fn () => null)->name('login');
        $this->app->bind('App\\Http\\Requests\\GenericRecordRequest', GenericRecordRequest::class);
        $headers = array_filter(['referer' => $referer]);

        $this->withSession(['blueadmin.returnpath' => '/admin/others', '_previous' => ['url' => 'http://localhost/admin/others']]);
        $this->get(route('admin.genericrecords.edit', $this->record), $headers)->assertOk();
        $this->put(route('admin.genericrecords.update', $this->record), ['headline' => 'New'])->assertRedirect($expected);

        $this->get(route('admin.genericrecords.create'), $headers)->assertOk();
        $this->post(route('admin.genericrecords.store'), ['headline' => 'New'])->assertRedirect($expected);
    }

    public function test_a_validation_error_keeps_the_page_to_return_to(): void
    {
        $this->app->bind('App\\Http\\Requests\\GenericRecordRequest', GenericRecordRequest::class);
        $edit = route('admin.genericrecords.edit', $this->record);

        $this->get($edit, ['referer' => 'http://localhost/admin/genericrecords?page=2']);
        $this->put(route('admin.genericrecords.update', $this->record), [], ['referer' => $edit])->assertRedirect($edit);
        $this->get($edit, ['referer' => $edit]);

        $this->put(route('admin.genericrecords.update', $this->record), ['headline' => 'New'])->assertRedirect('/admin/genericrecords?page=2');
    }

    public function test_the_show_page_marks_empty_values_but_not_false_or_zero(): void
    {
        $this->record->forceFill(['headline' => '0', 'stage' => null, 'active' => false])->save();

        $html = $this->visit(route('admin.genericrecords.show', $this->record));

        $this->assertSame(['0', 'Empty', '{"size":"a/b"}', 'No'], $this->texts($html, 'dl dd'));
        $this->assertCount(1, $html->querySelectorAll('dl dd [data-empty]'));
    }

    public function test_the_index_page_names_its_records_and_has_no_breadcrumbs(): void
    {
        $url = route('admin.genericrecords.index');

        $html = $this->visit($url);
        $this->assertNull($html->querySelector('[data-flux-breadcrumbs]'));
        $this->assertSame('Create New', $this->squish($html, 'a[href$="/genericrecords/create"]'));

        $html = $this->html(view('BlueAdminGeneric::index', ['config' => new KeyedRecordConfig])->render());
        $this->assertSame('New NCP record', $this->squish($html, 'a[href$="/genericrecords/create"]'));
        $this->assertNotNull($this->visit(route('admin.genericrecords.show', $this->record))->querySelector('[data-flux-breadcrumbs]'));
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
    #[TestWith(['index'])]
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

    private function assertFormButtons(HTMLDocument $html): void
    {
        $this->assertCount(1, $html->querySelectorAll('#formButton'));
        $this->assertSame('submit', $html->querySelector('form button#formButton')->getAttribute('type'));
        $this->assertCount(1, $html->querySelectorAll('#formButtonHelpText'));
        $this->assertNotNull($html->querySelector('[data-flux-main] form input[name="_blueadmin_form"]'));
        $this->assertNotNull($html->querySelector('[data-flux-main] form a[href="'.route('admin.genericrecords.index').'"]'));
    }

    private function squish(HTMLDocument $html, string $selector): string
    {
        return Str::squish($html->querySelector($selector)->textContent);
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

class KeyedRecordConfig extends GenericRecordConfig
{
    public $singular_name = 'NCP record';

    public $attributesToShow = ['id', 'headline'];
}

class GenericRecordController extends AdminController
{
    public const CONFIG = GenericRecordConfig::class;
}

class GenericRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['headline' => ['required']];
    }
}

class HiddenStageRecord extends GenericRecord
{
    protected $table = 'generic_records';

    protected $hidden = ['stage'];
}

class HiddenStageRecordConfig extends GenericRecordConfig
{
    public $CLASS = HiddenStageRecord::class;
}

class ChosenStageRecordConfig extends HiddenStageRecordConfig
{
    public $attributesToShow = ['headline', 'stage'];
}

class HiddenStageRecordController extends AdminController
{
    public const CONFIG = HiddenStageRecordConfig::class;
}

class ChosenStageRecordController extends AdminController
{
    public const CONFIG = ChosenStageRecordConfig::class;
}
