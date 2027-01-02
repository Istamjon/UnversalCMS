<?php

namespace App\Filament\Pages;

use App\Cms\Settings;
use App\Cms\Theme\SiteCode;
use App\Cms\Theme\Tracking;
use App\Filament\Support\InLanguage;
use App\Filament\Support\SettingsPage;
use App\Models\Entry;
use BackedEnum;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/** Kod yozmasdan hisoblagich ulash va cookie roziligi. Qoidalar App\Cms\Theme\Tracking ichida. */
class TrackingSettings extends SettingsPage
{
    protected static ?string $slug = 'tracking';

    protected static ?string $title = 'Hisoblagich va cookie';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Sozlamalar';

    protected static ?int $navigationSort = 3;

    public function getSubheading(): string|Htmlable|null
    {
        return __('Google va Yandex hisoblagichlari hamda cookie roziligi.');
    }

    protected function load(): array
    {
        return [
            ...collect(array_keys(Tracking::IDS))->mapWithKeys(fn (string $kind) => [$kind => Settings::get('track.'.$kind)])->all(),
            'webvisor' => (bool) Settings::get('track.webvisor'),
            'consent' => Tracking::asksConsent(), 'text' => (array) Settings::get('consent.text', []), 'policy_id' => Settings::get('consent.policy_id'),
        ];
    }

    protected function store(array $data): void
    {
        $values = ['track.webvisor' => (bool) ($data['webvisor'] ?? false), 'consent.on' => (bool) $data['consent']];
        foreach (array_keys(Tracking::IDS) as $kind) {
            if ($kind !== 'gtm' || static::canUseGtm()) {
                $values['track.'.$kind] = Tracking::id($kind, $data[$kind] ?? null);
            }
        }
        // Rozilik o'chiq paytda matni formada yo'q, avvalgisi turaveradi
        foreach (['text', 'policy_id'] as $key) {
            if (array_key_exists($key, $data)) {
                $values['consent.'.$key] = $data[$key];
            }
        }
        Settings::put($values);
    }

    /** GTM orqali saytga istalgan skript qo'shiladi, shuning uchun HTML kodi bilan bir xil ruxsat kerak. */
    public static function canUseGtm(): bool
    {
        return CustomHtml::canAccess();
    }

    public function form(Schema $schema): Schema
    {
        $field = fn (string $kind, string $label, string $example) => TextInput::make($kind)->label($label)->placeholder($example)->autocomplete(false)
            ->rule(fn () => fn (string $attribute, mixed $value, Closure $fail) => blank($value) || Tracking::id($kind, $value) || $fail(__('ID topilmadi. Namuna: :value', ['value' => $example])));
        $manual = preg_match('/googletagmanager|google-analytics|mc\.yandex/i', implode(' ', array_map(fn (string $key) => (string) Settings::get($key), SiteCode::HTML)));

        return $schema->statePath('data')->components([
            Section::make(__('Hisoblagichlar'))->description(__('ID yoki hisoblagich bergan kodning o\'zini qo\'ying, ID undan ajratib olinadi.'))->columns(['default' => 1, 'md' => 3])->schema([
                ...($manual ? [Text::make(__('HTML kodi sahifasida ham hisoblagich bor. Bittasini qoldiring, aks holda tashriflar ikki marta sanaladi.'))->color('warning')->columnSpanFull()] : []),
                $field('ga', 'Google Analytics 4', 'G-XXXXXXXXXX'),
                $field('metrika', __('Yandex Metrika'), '12345678'),
                $field('gtm', 'Google Tag Manager', 'GTM-XXXXXXX')->disabled(fn () => ! static::canUseGtm())
                    ->helperText(fn () => static::canUseGtm() ? null : __('Uni faqat "Tizim" ruxsati bor administrator o\'zgartiradi.')),
                Toggle::make('webvisor')->label(__('Metrika Webvisor'))->helperText(__('Tashrifchi harakatlari yozib olinadi.'))->columnSpanFull(),
            ]),
            Section::make(__('Cookie roziligi'))->schema([
                Toggle::make('consent')->label(__('Rozilik so\'ralsin'))->live()->helperText(__('Tashrifchi ruxsat bermaguncha yuqoridagi hisoblagichlar yuklanmaydi. Javobi 180 kun eslab qolinadi, sayt pastidagi havoladan o\'zgartiradi.')),
                InLanguage::fieldset(__('Matni'), fn (string $code) => Textarea::make('text.'.$code)->rows(3)->maxLength(500)->placeholder(__('site.cookie.text', [], $code)))
                    ->columns(['default' => 1, 'lg' => 3])->visible(fn (Get $get) => $get('consent')),
                Select::make('policy_id')->label(__('Maxfiylik siyosati sahifasi'))->searchable()->placeholder(__('Tanlanmagan'))->visible(fn (Get $get) => $get('consent'))
                    ->options(fn () => Entry::with('translations')->where('type', 'page')->get()->mapWithKeys(fn ($e) => [$e->id => $e->label()])),
                Text::make(__('"HTML kodi" sahifasidagi skript rozilikdan keyin ishlashi uchun uning tegiga type="text/plain" data-consent="statistics" (yoki "marketing") qo\'shing.'))->visible(fn (Get $get) => $get('consent')),
            ]),
        ]);
    }
}
