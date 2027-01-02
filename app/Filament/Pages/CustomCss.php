<?php

namespace App\Filament\Pages;

use App\Cms\Settings;
use App\Cms\Theme\SiteCode;
use App\Filament\Support\SettingsPage;
use BackedEnum;
use Closure;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class CustomCss extends SettingsPage
{
    protected static ?string $slug = 'custom-css';

    protected static ?string $title = 'CSS kodi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static string|UnitEnum|null $navigationGroup = 'Ko\'rinish';

    protected static ?int $navigationSort = 5;

    public function getSubheading(): string
    {
        return __('Saytning hamma sahifasiga qo\'shiladi va tema uslubidan keyin o\'qiladi. Tema yangilansa ham saqlanadi.');
    }

    protected function load(): array
    {
        return ['css' => (string) Settings::get(SiteCode::CSS)];
    }

    protected function store(array $data): void
    {
        Settings::put([SiteCode::CSS => trim((string) ($data['css'] ?? ''))]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([Section::make()->schema([
            CodeEditor::make('css')->label(__('CSS kodi'))->hiddenLabel()->language(Language::Css)->wrap()->extraAttributes(['class' => 'cms-code cms-code-tall'])
                ->rules(['max:'.SiteCode::MAX, fn () => fn (string $attribute, mixed $value, Closure $fail) => ($e = SiteCode::cssError((string) $value)) ? $fail($e) : null])
                ->helperText(__('Masalan: .btn { border-radius: 999px }')),
        ])]);
    }
}
