<?php

namespace App\Filament\Pages;

use App\Cms\System\BackupService;
use App\Filament\Support\Translated;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;
use UnitEnum;

class Backups extends Page
{
    use Translated;

    protected static ?string $slug = 'backups';

    protected static ?string $title = 'Zaxira nusxalar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Tizim';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.backups';

    public static function canAccess(): bool
    {
        return auth()->user()?->allows('system.manage') ?? false;
    }

    protected function getViewData(): array
    {
        $backups = app(BackupService::class);
        $current = $backups->current();

        return ['backups' => $backups->all(), 'current' => $current, 'percent' => $current ? $backups->percent($current) : 0];
    }

    /** Sahifa ochiq turganda har chaqiruv bitta bo'lakni bajaradi. */
    public function step(): void
    {
        abort_unless(static::canAccess(), 403);
        $backups = app(BackupService::class);
        if (! $backups->current()) {
            return;
        }
        try {
            if ($backups->step()['done']) {
                AuditLog::record('backup.created');
                Notification::make()->success()->title(__('Zaxira nusxa tayyor'))->body(__('Kompyuteringizga ham yuklab oling.'))->send();
            }
        } catch (Throwable $e) {
            Log::error('Zaxira xatosi: '.$e->getMessage());
            $backups->cancel();
            Notification::make()->danger()->title(__('Zaxira olinmadi'))->body($e->getMessage())->persistent()->send();
        }
    }

    public function cancel(): void
    {
        abort_unless(static::canAccess(), 403);
        app(BackupService::class)->cancel();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')->label(__('Zaxira olish'))->icon(Heroicon::OutlinedPlus)
                ->disabled(fn () => (bool) app(BackupService::class)->current())
                ->schema([Toggle::make('media')->label(__('Fayllar va temalar bilan'))->default(true)])
                ->modalSubmitActionLabel(__('Boshlash'))->modalWidth('md')
                ->action(fn (array $data) => app(BackupService::class)->start((bool) $data['media'])),
        ];
    }

    public function deleteAction(): Action
    {
        return Action::make('delete')->label(__('O\'chirish'))->icon(Heroicon::Trash)->color('danger')->link()->requiresConfirmation()->modalDescription(__('Tiklab bo\'lmaydi.'))
            ->action(function (array $arguments) {
                $file = basename((string) $arguments['file']);
                if (in_array($file, array_column(app(BackupService::class)->all(), 'name'), true)) {
                    unlink(app(BackupService::class)->dir().'/'.$file);
                    AuditLog::record('backup.deleted', $file);
                }
            });
    }

    public function restoreAction(): Action
    {
        return Action::make('restore')->databaseTransaction(false)->label(__('Bazani qaytarish'))->icon(Heroicon::ArrowUturnLeft)->color('warning')->link()->requiresConfirmation()
            ->modalDescription(__('Kontent, foydalanuvchilar va sozlamalar nusxadagi holatga qaytadi. Avval joriy bazadan nusxa olinadi. Fayllar o\'zgarmaydi.'))->modalSubmitActionLabel(__('Qaytarish'))
            ->action(function (array $arguments) {
                $backups = app(BackupService::class);
                $file = basename((string) $arguments['file']);
                abort_unless(in_array($file, array_column($backups->all(), 'name'), true), 404);
                if ($backups->current()) {
                    Notification::make()->warning()->title(__('Avval boshlangan zaxira tugasin'))->send();

                    return;
                }
                $safety = $backups->run(false, 'qaytarishdan-oldin');
                try {
                    $backups->restoreDatabase($backups->dir().'/'.$file);
                    Artisan::call('migrate', ['--force' => true]);
                } catch (Throwable $e) {
                    Log::error('Qaytarish xatosi: '.$e->getMessage());
                    $backups->restoreDatabase($safety);
                    Notification::make()->danger()->title(__('Qaytarilmadi, oldingi holat saqlandi'))->body($e->getMessage())->persistent()->send();

                    return;
                } finally {
                    Cache::flush();
                }
                AuditLog::record('backup.restored', $file);
                Notification::make()->success()->title(__('Baza qaytarildi'))->send();
            });
    }
}
