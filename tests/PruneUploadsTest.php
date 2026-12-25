<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;

class PruneUploadsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_old_uploads_are_removed_and_newer_ones_stay(): void
    {
        $this->age('filepond/Ab3dEf6hIj9kLm2n/a.pdf', 25);
        $this->age('filepond/Zb3dEf6hIj9kLm2n/a.pdf', 23);
        $this->age('blue-admin/rich-text/0197a000-0000-4000-8000-000000000001/b.png', 25);
        $this->age('blue-admin/rich-text/0197a000-0000-4000-8000-000000000002/b.png', 23);

        $this->artisan('blue-admin:prune-uploads')->expectsOutputToContain('Removed 2 files.')->assertSuccessful();

        $this->assertSame(['blue-admin/rich-text/0197a000-0000-4000-8000-000000000002/b.png', 'filepond/Zb3dEf6hIj9kLm2n/a.pdf'], Storage::disk('local')->allFiles());
        $this->assertSame(['filepond/Zb3dEf6hIj9kLm2n'], Storage::disk('local')->directories('filepond'));
    }

    public function test_other_files_stay(): void
    {
        $this->age('report.pdf', 100);
        $this->age('invoices/2020/a.pdf', 100);
        $this->age('filepond/.gitignore', 100);

        $this->artisan('blue-admin:prune-uploads')->expectsOutputToContain('Removed 0 files.')->assertSuccessful();

        $this->assertCount(3, Storage::disk('local')->allFiles());
    }

    public function test_other_folders_in_the_upload_folder_stay(): void
    {
        $this->age('filepond/42/contract.pdf', 100);
        $this->age('filepond/annual-reports-1/a.pdf', 100);
        $this->age('blue-admin/rich-text/logos/a.png', 100);

        $this->artisan('blue-admin:prune-uploads')->expectsOutputToContain('Removed 0 files.')->assertSuccessful();

        $this->assertCount(3, Storage::disk('local')->allFiles());
    }

    public function test_the_configured_folder_and_hours_are_used(): void
    {
        Storage::fake('temp');
        config()->set('blue-admin.filepond_temporary_files_disk', 'temp');
        config()->set('blue-admin.filepond_temporary_files_path', 'waiting');
        Storage::disk('temp')->put('waiting/Ab3dEf6hIj9kLm2n/a.pdf', 'x');
        touch(Storage::disk('temp')->path('waiting/Ab3dEf6hIj9kLm2n/a.pdf'), now()->subHours(3)->timestamp);

        $this->artisan('blue-admin:prune-uploads --hours=2')->assertSuccessful();

        $this->assertSame([], Storage::disk('temp')->allFiles());
    }

    #[TestWith(['/'])]
    #[TestWith(['.'])]
    #[TestWith(['./'])]
    #[TestWith(['..'])]
    #[TestWith(['x/..'])]
    #[TestWith(['filepond/../invoices'])]
    public function test_a_folder_that_is_the_whole_disk_is_refused(string $path): void
    {
        config()->set('blue-admin.filepond_temporary_files_path', $path);
        $this->age('invoices/2020/a.pdf', 100);
        $this->age('blue-admin/rich-text/0197a000-0000-4000-8000-000000000001/b.png', 100);

        $this->artisan('blue-admin:prune-uploads')->assertFailed();

        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    #[TestWith(['0'])]
    #[TestWith(['-1'])]
    #[TestWith(['many'])]
    public function test_wrong_hours_are_refused(string $hours): void
    {
        $this->age('filepond/Ab3dEf6hIj9kLm2n/a.pdf', 100);

        $this->artisan("blue-admin:prune-uploads --hours={$hours}")->assertFailed();

        Storage::disk('local')->assertExists('filepond/Ab3dEf6hIj9kLm2n/a.pdf');
    }

    private function age(string $path, int $hoursAgo): void
    {
        Storage::disk('local')->put($path, 'x');
        touch(Storage::disk('local')->path($path), now()->subHours($hoursAgo)->timestamp);
    }
}
