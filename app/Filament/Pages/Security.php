<?php

namespace App\Filament\Pages;

use App\Cms\Settings;
use App\Filament\Support\SettingsPage;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/** Panelga kirish va formalar himoyasi. */
class Security extends SettingsPage
{
    protected static ?string $slug = 'security';

    protected static ?string $title = 'Xavfsizlik';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Sozlamalar';

    protected static ?int $navigationSort = 6;

    public function getSubheading(): string|Htmlable|null
    {
        return __('Panelga kirish va formalar himoyasi.');
    }

    protected function load(): array
    {
        return ['two_factor' => (bool) Settings::get('security.two_factor')];
    }

    protected function store(array $data): void
    {
        Settings::put(['security.two_factor' => (bool) $data['two_factor']]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('Ikki bosqichli kirish'))->description(__('Paroldan keyin telefondagi ilova bergan kod so\'raladi. Har kim o\'z profilida yoqadi.'))
                ->headerActions([Action::make('profile')->label(__('Profilni ochish'))->link()->url(fn () => filament()->getProfileUrl())])->schema([
                    Toggle::make('two_factor')->label(__('Hamma uchun majburiy'))->helperText(fn () => __('Hozir :count ta xodimdan :on tasida yoqilgan. Qolganlari keyingi sahifada yoqishi so\'raladi.', [
                        'count' => User::where('is_active', true)->count(), 'on' => User::where('is_active', true)->whereNotNull('app_authentication_secret')->count(),
                    ])),
                ]),
        ]);
    }
}
