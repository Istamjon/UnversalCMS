<?php

namespace App\Filament\Pages;

use App\Cms\Forms\Captcha;
use App\Cms\Panel\Failures;
use App\Cms\Settings;
use App\Filament\Support\SettingsPage;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Crypt;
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
        return ['two_factor' => (bool) Settings::get('security.two_factor'), 'provider' => Settings::get('captcha.provider') ?: null, 'key' => Settings::get('captcha.key'), 'secret' => ''];
    }

    protected function store(array $data): void
    {
        $provider = $data['provider'] ?? null;
        $values = ['security.two_factor' => (bool) $data['two_factor'], 'captcha.provider' => $provider];
        if ($provider) {
            $values['captcha.key'] = trim((string) $data['key']);
            if (filled($data['secret'] ?? null)) {
                $values['captcha.secret'] = Crypt::encryptString(trim($data['secret']));
            }
        }
        Failures::clear(Failures::CAPTCHA);
        Settings::put($values);
    }

    private function hasSecret(?string $provider): bool
    {
        return $provider && $provider === Settings::get('captcha.provider') && filled(Settings::get('captcha.secret'));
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
            Section::make(__('Formalar uchun captcha'))->description(__('Robotlardan oddiy himoya doim ishlaydi. Spam baribir kelsa, captcha qo\'shing.'))->columns(['default' => 1, 'md' => 2])->schema([
                Select::make('provider')->label(__('Xizmat'))->placeholder(__('O\'chiq'))->options(array_column(array_map(fn (string $id, array $p) => [$id, $p['name']], array_keys(Captcha::PROVIDERS), Captcha::PROVIDERS), 1, 0))->live()->columnSpanFull()
                    ->helperText(__('Turnstile bepul va ko\'pincha hech narsa bosishni so\'ramaydi.')),
                TextInput::make('key')->label(__('Sayt kaliti (site key)'))->required()->maxLength(200)->autocomplete(false)->visible(fn (Get $get) => filled($get('provider'))),
                TextInput::make('secret')->label(__('Maxfiy kalit (secret key)'))->password()->revealable()->autocomplete('new-password')->maxLength(300)->visible(fn (Get $get) => filled($get('provider')))
                    ->required(fn (Get $get) => ! $this->hasSecret($get('provider')))->placeholder(fn (Get $get) => $this->hasSecret($get('provider')) ? __('Saqlangan') : null)
                    ->helperText(fn (Get $get) => $this->hasSecret($get('provider')) ? __('Bo\'sh bo\'lsa, o\'zgarmaydi') : null)
                    ->rule(fn (Get $get) => fn (string $attribute, mixed $value, Closure $fail) => blank($value) || ! ($error = Captcha::secretError((string) $get('provider'), trim((string) $value))) || $fail($error)),
                Text::make(__('Xizmat ishlamay qolsa, arizalar baribir qabul qilinadi. O\'z aloqa formasi bor eski temada captcha ko\'rinmaydi, undagi arizalar o\'tmaydi: "Aloqa formasi" blokidan foydalaning.'))->columnSpanFull()->visible(fn (Get $get) => filled($get('provider'))),
            ]),
        ]);
    }
}
