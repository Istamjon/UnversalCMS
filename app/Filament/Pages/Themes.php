<?php

namespace App\Filament\Pages;

use App\Cms\PageCache;
use App\Cms\Settings;
use App\Cms\Theme\ThemeForm;
use App\Cms\Theme\ThemeInstaller;
use App\Cms\Theme\ThemeManager;
use App\Filament\Support\SettingsPage;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use RuntimeException;
use UnitEnum;

class Themes extends SettingsPage
{
    protected static ?string $slug = 'themes';

    protected static ?string $title = 'Temalar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = 'Sozlamalar';

    protected static ?int $navigationSort = 3;

    private function manager(): ThemeManager
    {
        return app(ThemeManager::class);
    }

    protected function load(): array
    {
        $slug = $this->manager()->active();
        $data = Settings::get("theme.{$slug}", []);
        foreach ($this->manager()->fields($slug) as $field) {
            if (empty($field['translatable']) && array_key_exists('default', $field)) {
                $data[$field['key']] ??= $field['default'];
            }
        }

        return $data;
    }

    protected function store(array $data): void
    {
        $slug = $this->manager()->active();
        // Shart bilan yashiringan maydonlar qiymati yo'qolmasin
        Settings::put(["theme.{$slug}" => [...Settings::get("theme.{$slug}", []), ...$data]]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components(ThemeForm::components($this->manager()->manifest($this->manager()->active()) ?? []));
    }

    public function getHeader(): ?View
    {
        return view('filament.themes', [
            'page' => $this, 'themes' => $this->manager()->all(), 'active' => $this->manager()->active(),
            'system' => auth()->user()->allows('system.manage'),
        ]);
    }

    public function activate(string $slug): void
    {
        abort_unless(static::canAccess() && isset($this->manager()->all()[$slug]), 403);
        Settings::put(['theme.active' => $slug]);
        $this->manager()->boot();
        AuditLog::record('theme.activated', $slug);
        $this->redirect(static::getUrl());
    }

    public function removeAction(): Action
    {
        return Action::make('remove')->label(__('O\'chirish'))->color('danger')->link()->requiresConfirmation()->modalDescription(__('Tema fayllari o\'chadi, tiklab bo\'lmaydi.'))
            ->visible(fn () => auth()->user()->allows('system.manage'))
            ->action(function (array $arguments, ThemeInstaller $installer) {
                try {
                    $installer->delete((string) $arguments['slug']);
                    AuditLog::record('theme.deleted', $arguments['slug']);
                    Notification::make()->success()->title(__('Tema o\'chirildi'))->send();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public function installAction(): Action
    {
        return Action::make('install')->label(__('Tema o\'rnatish'))->icon(Heroicon::OutlinedArrowUpTray)
            ->visible(fn () => auth()->user()->allows('system.manage'))
            ->modalDescription(__('Tema serverda PHP kod bajaradi. Faqat ishonchli manbadan o\'rnating.'))->modalSubmitActionLabel(__('O\'rnatish'))
            ->schema([
                FileUpload::make('zip')->label(__('ZIP fayl'))->required()->storeFiles(false)->acceptedFileTypes(['application/zip', 'application/x-zip-compressed', 'application/octet-stream'])->maxSize((int) (config('cms.theme.max_bytes') / 1024)),
                Checkbox::make('trust')->label(__('Imzosiz temaga ruxsat')),
            ])
            ->action(function (array $data, ThemeInstaller $installer, Action $action) {
                try {
                    $info = $installer->inspect($data['zip']->getRealPath());
                    $slug = $installer->install($data['zip']->getRealPath(), (bool) $data['trust']);
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title(__('Tema o\'rnatilmadi'))->body($e->getMessage())->persistent()->send();
                    $action->halt();

                    return;
                }
                AuditLog::record('theme.installed', $slug.($info['signed'] ? ' (imzolangan)' : ' (imzosiz)'));
                PageCache::flush();
                Notification::make()->success()->title(__('Tema o\'rnatildi'))->body(implode("\n", $info['warnings']) ?: __('Uni ro\'yxatdan yoqing.'))->send();
            });
    }
}
