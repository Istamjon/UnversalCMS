<?php

namespace App\Filament\Pages;

use App\Cms\Settings;
use App\Cms\Theme\ThemeForm;
use App\Cms\Theme\ThemeManager;
use App\Filament\Support\SettingsPage;
use BackedEnum;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Faol temaning theme.json da belgilangan sozlamalari. */
class ThemeOptions extends SettingsPage
{
    protected static ?string $slug = 'theme-options';

    protected static ?string $title = 'Tema sozlamalari';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Ko\'rinish';

    protected static ?int $navigationSort = 4;

    private function manager(): ThemeManager
    {
        return app(ThemeManager::class);
    }

    public function getSubheading(): string
    {
        return __('Faol tema: :value', ['value' => $this->manager()->manifest($this->manager()->active())['name'] ?? '']);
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
        return $schema->statePath('data')->components(ThemeForm::components($this->manager()->manifest($this->manager()->active()) ?? []) ?: [Text::make(__('Bu temada sozlama yo\'q.'))]);
    }
}
