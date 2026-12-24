<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Ndeblauw\BlueAdmin\Http\Controllers\AdminController;
use Ndeblauw\BlueAdmin\Models\BlueAdminModel;

class FieldRoundTripTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $submitted = [
        'title' => 'Horizon "Europe" & más',
        'summary' => 'Line 1',
        'active' => '1',
        'status' => '2',
        'owner' => '3',
        'day' => '2027-01-31',
        'hour' => '09:30',
        'starts_at' => '2027-01-31T09:30',
        'tags' => ['1', '3'],
    ];

    private RoundTripRecord $record;

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('b', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:']);
        $app->bind('App\\Http\\Requests\\RoundTripRecordRequest', RoundTripRecordRequest::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('round_trip_records', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->boolean('active');
            $table->integer('status')->nullable();
            $table->integer('owner')->nullable();
            $table->date('day')->nullable();
            $table->string('hour')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->timestamps();
        });

        Schema::create('round_trip_tags', function (Blueprint $table): void {
            $table->id();
        });

        Schema::create('round_trip_record_round_trip_tag', function (Blueprint $table): void {
            $table->foreignId('round_trip_record_id');
            $table->foreignId('round_trip_tag_id');
        });

        Route::middleware('web')->name('admin.')->prefix('admin')->group(function (): void {
            Route::resource('roundtriprecords', RoundTripRecordController::class);
        });

        $this->record = RoundTripRecord::create([
            'title' => 'Horizon "Europe" & más',
            'summary' => 'Line 1',
            'active' => true,
            'status' => 2,
            'owner' => 3,
            'day' => '2027-01-31',
            'hour' => '09:30',
            'starts_at' => '2027-01-31 09:30:00',
        ]);

        collect([1, 2, 3])->each(fn (int $id) => RoundTripTag::create(['id' => $id]));
        $this->record->tags()->attach([1, 3]);
    }

    public function test_saving_the_contract_values_changes_nothing(): void
    {
        $before = $this->record->fresh()->toArray();

        $this->put("/admin/roundtriprecords/{$this->record->id}", $this->submitted)
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(Arr::except($before, 'updated_at'), Arr::except($this->record->fresh()->toArray(), 'updated_at'));
        $this->assertEquals([1, 3], $this->record->tags()->pluck('round_trip_tags.id')->sort()->values()->all());
    }

    public function test_saving_without_tags_clears_them(): void
    {
        $this->put("/admin/roundtriprecords/{$this->record->id}", Arr::except($this->submitted, 'tags'))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(0, $this->record->tags()->count());
    }
}

class RoundTripRecord extends Model
{
    protected $guarded = [];

    protected $casts = [
        'active' => 'boolean',
        'day' => 'date',
        'starts_at' => 'datetime',
    ];

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(RoundTripTag::class);
    }
}

class RoundTripTag extends Model
{
    public $timestamps = false;

    protected $guarded = [];
}

class RoundTripRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string'],
            'summary' => ['nullable', 'string'],
            'active' => ['required', 'boolean'],
            'status' => ['nullable', 'integer'],
            'owner' => ['nullable', 'integer'],
            'day' => ['nullable', 'date'],
            'hour' => ['nullable', 'date_format:H:i'],
            'starts_at' => ['nullable', 'date'],
            'tags' => ['nullable', 'array'],
        ];
    }
}

class RoundTripRecordConfig extends BlueAdminModel
{
    public $CLASS = RoundTripRecord::class;

    public $name_to_use = 'Records';

    /** @var array<int, string> */
    public array $belongsToMany = ['tags'];
}

class RoundTripRecordController extends AdminController
{
    public const CONFIG = RoundTripRecordConfig::class;
}
