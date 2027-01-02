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

/** Bu yerdagi skript saytga kirgan administrator nomidan ham ish bajara oladi, shuning uchun tema o'rnatish bilan bir xil ruxsat kerak. */
class CustomHtml extends SettingsPage
{
    protected static string $ability = 'system.manage';

    protected static ?string $slug = 'custom-html';

    protected static ?string $title = 'HTML kodi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCodeBracketSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Ko\'rinish';

    protected static ?int $navigationSort = 6;

    public function getSubheading(): string
    {
        return __('Google Analytics, Yandex Metrika, chat va tasdiqlash kodlari uchun. Kod har bir tashrifchida ishlaydi, faqat ishonchli manbadan qo\'ying.');
    }

    protected function load(): array
    {
        return array_map(fn (string $key) => (string) Settings::get($key), SiteCode::HTML);
    }

    protected function store(array $data): void
    {
        Settings::put(collect(SiteCode::HTML)->mapWithKeys(fn (string $key, string $place) => [$key => trim((string) ($data[$place] ?? ''))])->all());
    }

    public function form(Schema $schema): Schema
    {
        $editor = fn (string $place, string $title, string $help) => Section::make($title)->description($help)->schema([
            CodeEditor::make($place)->label($title)->hiddenLabel()->language(Language::Html)->wrap()->extraAttributes(['class' => 'cms-code'])
                ->rules(['max:'.SiteCode::MAX, fn () => fn (string $attribute, mixed $value, Closure $fail) => ($e = SiteCode::htmlError((string) $value)) ? $fail($e) : null]),
        ]);

        return $schema->statePath('data')->components([
            $editor('head', __('<head> ichiga'), __('meta, link va script teglari: hisoblagich, qidiruv tizimi tasdig\'i.')),
            $editor('body', __('Sahifa boshiga'), __('<body> dan keyin: masalan, Google Tag Manager ning noscript qismi.')),
            $editor('footer', __('Sahifa oxiriga'), __('</body> dan oldin: chat oynasi va boshqa vidjetlar.')),
        ]);
    }
}
