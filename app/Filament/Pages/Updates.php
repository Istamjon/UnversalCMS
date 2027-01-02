<?php

namespace App\Filament\Pages;

use App\Cms\System\BackupService;
use App\Cms\System\UpdateService;
use App\Filament\Support\Translated;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\File;
use Livewire\Attributes\Locked;
use Throwable;
use UnitEnum;

class Updates extends Page
{
    use Translated;

    protected static ?string $slug = 'updates';

    protected static ?string $title = 'Yangilash';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static string|UnitEnum|null $navigationGroup = 'Tizim';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.updates';

    #[Locked]
    public ?string $zip = null;

    #[Locked]
    public ?string $version = null;

    #[Locked]
    public ?string $backup = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->allows('system.manage') ?? false;
    }

    protected function getViewData(): array
    {
        $current = $this->backup ? app(BackupService::class)->current() : null;
        $log = app(UpdateService::class)->dir().'/history.log';

        return ['percent' => $current ? app(BackupService::class)->percent($current) : 0, 'history' => is_file($log) ? array_slice(array_reverse(file($log, FILE_IGNORE_NEW_LINES)), 0, 8) : []];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('choose')->label(__('Paket tanlash'))->icon(Heroicon::OutlinedArrowUpTray)->hidden(fn () => (bool) $this->backup)
                ->schema([
                    FileUpload::make('file')->label(__('Paket (ZIP)'))->storeFiles(false)->acceptedFileTypes(['application/zip', 'application/x-zip-compressed', 'application/octet-stream'])
                        ->helperText(__('Ko\'pi bilan :value. Kattasini FTP orqali storage/app/private/updates papkasiga yuklang.', ['value' => ini_get('upload_max_filesize')])),
                    Select::make('local')->label(__('Serverdagi paket'))->options(fn () => app(UpdateService::class)->uploaded())->visible(fn () => (bool) app(UpdateService::class)->uploaded()),
                ])
                ->modalSubmitActionLabel(__('Tekshirish'))
                ->action(function (array $data, UpdateService $updates) {
                    $path = ! empty($data['file']) ? $data['file']->getRealPath() : (isset($updates->uploaded()[$data['local'] ?? '']) ? $updates->dir().'/'.$data['local'] : null);
                    if (! $path) {
                        Notification::make()->warning()->title(__('Paketni tanlang'))->send();

                        return;
                    }
                    try {
                        $info = $updates->inspect($path);
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title(__('Paket qabul qilinmadi'))->body($e->getMessage())->persistent()->send();

                        return;
                    }
                    $keep = $updates->dir()."/cms-{$info['version']}.zip";
                    if (realpath($path) !== $keep && $path !== $keep) {
                        File::copy($path, $keep);
                    }
                    [$this->zip, $this->version] = [basename($keep), $info['version']];
                }),
        ];
    }

    public function begin(): void
    {
        abort_unless(static::canAccess() && $this->zip, 403);
        $backups = app(BackupService::class);
        if ($backups->current()) {
            Notification::make()->warning()->title(__('Avval boshlangan zaxira tugasin'))->send();

            return;
        }
        $this->backup = $backups->start(false, 'yangilashdan-oldin')['name'];
    }

    /** Avval bazadan nusxa olinadi, keyin ish yangilagichga o'tadi. */
    public function step(): void
    {
        abort_unless(static::canAccess() && $this->zip && $this->backup, 403);
        $backups = app(BackupService::class);
        try {
            if ($backups->current() && ! $backups->step()['done']) {
                return;
            }
            $url = app(UpdateService::class)->handOver(app(UpdateService::class)->dir().'/'.$this->zip, $backups->dir()."/{$this->backup}.zip");
            AuditLog::record('update.started', config('cms.version').' -> '.$this->version);
            $this->redirect($url);
        } catch (Throwable $e) {
            $backups->cancel();
            $this->backup = null;
            Notification::make()->danger()->title(__('Yangilash boshlanmadi'))->body($e->getMessage())->persistent()->send();
        }
    }
}
