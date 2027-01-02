<?php

namespace Tests\Feature;

use App\Cms\Panel\Failures;
use App\Cms\Settings;
use App\Cms\System\BackupSchedule;
use App\Cms\System\BackupService;
use App\Filament\Pages\Backups;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class BackupScheduleTest extends TestCase
{
    /** @return list<string> */
    private function names(): array
    {
        return array_column(app(BackupService::class)->all(), 'name');
    }

    private function old(string $name, int $days): void
    {
        file_put_contents($path = app(BackupService::class)->dir().'/'.$name, 'x');
        touch($path, now()->subDays($days)->timestamp);
    }

    public function test_schedule_is_off_until_it_is_turned_on(): void
    {
        $this->assertNull(BackupSchedule::next());
        BackupSchedule::tick();
        $this->actingAs($this->user())->get('/admin')->assertOk();
        $this->assertSame([], $this->names());

        Livewire::test(Backups::class)->assertSee('Avtomatik zaxira o\'chiq')->callAction('schedule', ['every' => 'daily', 'keep' => 2, 'media' => false])->assertHasNoActionErrors()->assertSee('Avtomatik: har kuni');
        $this->assertSame(['daily', 2], [BackupSchedule::every(), BackupSchedule::keep()]);
        // Panelga keyingi kirishda olinadi, jurnalda uni kim ochgani emas, tizim turadi
        $this->get('/admin')->assertOk();
        $this->app->terminate();
        $this->assertStringStartsWith('avto-', $this->names()[0]);
        $this->assertNull(AuditLog::where('action', 'backup.created')->sole()->user_id);
        $this->assertTrue(BackupSchedule::next()->isFuture());
    }

    public function test_only_its_own_old_copies_are_deleted(): void
    {
        Settings::putQuietly(['backup.every' => 'weekly', 'backup.keep' => 2]);
        $this->old('avto-a.zip', 30);
        $this->old('avto-b.zip', 20);
        $this->old('avto-c.zip', 6);
        $this->old('zaxira-qol.zip', 90);
        $this->assertTrue(BackupSchedule::run()); // hali vaqti kelmagan
        $this->assertCount(4, $this->names());

        $this->travel(2)->days();
        while (! BackupSchedule::run());
        $names = $this->names();
        $this->assertCount(3, $names);
        $this->assertContains('avto-c.zip', $names);
        $this->assertContains('zaxira-qol.zip', $names);
    }

    public function test_it_waits_for_a_manual_copy_but_not_for_an_abandoned_one(): void
    {
        Settings::putQuietly(['backup.every' => 'daily']);
        $backups = app(BackupService::class);
        $manual = $backups->start(false)['name'];
        $this->assertFalse(BackupSchedule::run());
        $this->assertSame($manual, $backups->current()['name']);

        touch($backups->dir().'/current.json', time() - 4000);
        while (! BackupSchedule::run());
        $this->assertStringStartsWith('avto-', $this->names()[0]);
        $this->assertSame([], glob($backups->dir().'/*.jsonl'));
    }

    public function test_failure_is_shown_and_retried_later(): void
    {
        Settings::putQuietly(['backup.every' => 'daily']);
        $backups = app(BackupService::class);
        $backups->start(false, BackupSchedule::LABEL);
        $state = $backups->current();
        file_put_contents($backups->dir().'/current.json', json_encode([...$state, 'tables' => ['yoq_jadval'], 'total' => 1]));
        $this->assertTrue(BackupSchedule::run());

        $this->assertNotNull(Failures::last(Failures::BACKUP));
        $this->assertNull($backups->current());
        $this->actingAs($this->user());
        Livewire::test(Backups::class)->assertSee('Avtomatik zaxira olinmadi');
        $this->get('/admin')->assertOk()->assertSee('Oxirgisi olinmadi');
        $this->assertSame([], $this->names());

        Cache::forget('cms.backup_wait');
        $this->get('/admin')->assertOk();
        $this->app->terminate();
        $this->assertCount(1, $this->names());
        $this->assertNull(Failures::last(Failures::BACKUP));
    }

    public function test_two_requests_do_not_write_together_and_form_files_are_included(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('forms/2027-01/abc', 'rezyume');
        $backups = app(BackupService::class);
        $backups->start(true);
        $before = $backups->current();
        $lock = fopen($backups->dir().'/lock', 'c');
        flock($lock, LOCK_EX);
        $this->assertSame($before, $backups->step());
        fclose($lock);

        while (! ($state = $backups->step())['done']);
        $zip = new ZipArchive;
        $zip->open($backups->dir()."/{$state['name']}.zip");
        $this->assertSame('rezyume', $zip->getFromName('storage/app/private/forms/2027-01/abc'));
    }
}
