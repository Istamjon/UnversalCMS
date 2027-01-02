<?php

namespace App\Filament\Pages;

use App\Cms\Seo\Robots;
use App\Cms\Settings;
use App\Filament\Support\SettingsPage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class RobotsEditor extends SettingsPage
{
    protected static ?string $slug = 'robots';

    protected static ?string $title = 'robots.txt';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Ko\'rinish';

    protected static ?int $navigationSort = 7;

    public function getSubheading(): string
    {
        return __('Qidiruv robotlariga saytning qaysi joyini o\'qimaslikni aytadi. Sitemap qatori o\'zi qo\'shiladi.');
    }

    protected function load(): array
    {
        return ['text' => Robots::text()];
    }

    protected function store(array $data): void
    {
        Settings::put([Robots::KEY => trim((string) ($data['text'] ?? ''))]);
    }

    /** Saqlangan matn ishlamaydigan yoki saytni yopib qo'yadigan holatlar. @return list<string> */
    public function warnings(string $text): array
    {
        return array_values(array_filter([
            is_file(public_path('robots.txt')) ? __('Serverda public/robots.txt fayli bor. Sayt o\'shani beradi, bu yerdagi matn ishlamaydi. Faylni o\'chiring.') : null,
            Settings::get('seo.discourage') ? __('Sayt qidiruvdan yopilgan, shuning uchun robots.txt hammasini taqiqlaydi. Sozlamalar, Umumiy, SEO bo\'limida ochiladi.') : null,
            Robots::blocksAll($text) ? __('"Disallow: /" butun saytni qidiruvdan yopadi.') : null,
        ]));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            View::make('filament.robots-warnings')->viewData(fn (Get $get) => ['warnings' => $this->warnings((string) $get('text'))]),
            Section::make()->schema([
                Textarea::make('text')->label('robots.txt')->hiddenLabel()->rows(12)->maxLength(5000)->live(debounce: 600)->extraInputAttributes(['class' => 'cms-mono', 'spellcheck' => 'false'])
                    ->helperText(__('Bo\'sh saqlansa, standart matn qaytadi.')),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('open')->label(__('Saytda ochish'))->color('gray')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->url('/robots.txt', shouldOpenInNewTab: true)];
    }
}
