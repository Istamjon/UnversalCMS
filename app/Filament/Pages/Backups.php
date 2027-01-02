<?php

namespace App\Filament\Pages;

use App\Cms\Forms\TelegramDelivery;
use App\Cms\Panel\Failures;
use App\Cms\Settings;
use App\Cms\System\BackupSchedule;
use App\Cms\System\BackupService;
use App\Filament\Support\Translated;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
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

        return ['backups' => $backups->all(), 'current' => $current, 'percent' => $current ? $backups->percent($current) : 0,
            'every' => static::periods()[BackupSchedule::every()] ?? null, 'next' => BackupSchedule::next(), 'failed' => Failures::last(Failures::BACKUP)];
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
            $state = $backups->step();
            if ($state['done']) {
                BackupSchedule::isOwn($state['name']) ? BackupSchedule::finish() : AuditLog::record('backup.created', $state['name'].'.zip');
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
        $backups = app(BackupService::class);
        if (BackupSchedule::isOwn($backups->current()['name'] ?? '')) {
            BackupSchedule::pause();
        }
        $backups->cancel();
    }

    /** @return array<string, string> */
    private static function periods(): array
    {
        return ['daily' => __('Har kuni'), 'weekly' => __('Har hafta'), 'monthly' => __('Har oy')];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('schedule')->label(__('Jadval'))->icon(Heroicon::OutlinedClock)->color('gray')->modalHeading(__('Avtomatik zaxira'))->modalWidth('md')->modalSubmitActionLabel(__('Saqlash'))
                ->modalDescription(TelegramDelivery::detached() ? __('Cron kerak emas: tunda, soat 03:00 dan keyin saytga birinchi kirilganda olinadi.')
                    : __('Soat 03:00 dan keyin panelga birinchi kirilganda olinadi. Hostingda cron bo\'lsa, soatiga bir marta shu buyruqni qo\'ying: :value', ['value' => 'php artisan cms:backup']))
                ->fillForm(fn () => ['every' => BackupSchedule::every(), 'keep' => BackupSchedule::keep(), 'media' => (bool) Settings::get('backup.media')])
                ->schema([
                    Select::make('every')->label(__('Qachon'))->placeholder(__('O\'chiq'))->options(static::periods())->live(),
                    TextInput::make('keep')->label(__('Nechta nusxa saqlansin'))->integer()->minValue(1)->maxValue(BackupSchedule::MAX_KEEP)->required()->helperText(__('Eskisi o\'chadi. Qo\'lda olingan nusxalarga tegilmaydi.'))->visible(fn (Get $get) => filled($get('every'))),
                    Toggle::make('media')->label(__('Fayllar va temalar bilan'))->helperText(__('Ko\'p joy oladi: har nusxada hamma rasm takrorlanadi.'))->visible(fn (Get $get) => filled($get('every'))),
                ])
                ->action(function (array $data) {
                    abort_unless(static::canAccess(), 403);
                    Settings::putQuietly(['backup.every' => $data['every'] ?? null, ...(isset($data['keep']) ? ['backup.keep' => (int) $data['keep'], 'backup.media' => (bool) ($data['media'] ?? false)] : [])]);
                    Cache::forget('cms.backup_next');
                    Cache::forget('cms.backup_wait');
                    Failures::clear(Failures::BACKUP);
                    AuditLog::record('settings.updated', __('Avtomatik zaxira'));
                    Notification::make()->success()->title(__('Saqlandi'))->send();
                }),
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
