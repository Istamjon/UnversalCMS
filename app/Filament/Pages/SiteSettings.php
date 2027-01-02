<?php

namespace App\Filament\Pages;

use App\Cms\Languages;
use App\Cms\Settings;
use App\Filament\Support\MediaSelect;
use App\Filament\Support\SettingsPage;
use App\Models\Entry;
use App\Providers\AppServiceProvider;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
use UnitEnum;

class SiteSettings extends SettingsPage
{
    protected static ?string $slug = 'settings';

    protected static ?string $title = 'Umumiy sozlamalar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Sozlamalar';

    protected static ?int $navigationSort = 1;

    /** Formadagi "__" bazadagi "." ga mos: Filament nuqtani ichma-ich massiv deb o'qiydi. */
    private const KEYS = [
        'site.title', 'site.description', 'site.timezone', 'site.home_id', 'site.logo_id', 'site.logo_dark_id', 'site.favicon_id',
        'org.legal_name', 'org.email', 'org.phone', 'org.address', 'org.socials', 'contact.recipient',
        'seo.discourage', 'seo.robots', 'seo.default_media_id', 'seo.template.page', 'seo.template.post', 'seo.template.case', 'seo.template.vacancy', 'seo.template.archive',
        'mail.mailer', 'mail.host', 'mail.port', 'mail.username', 'mail.password', 'mail.from',
        'site.mode', 'site.headless_url', 'site.preview_path', 'webhook.url', 'webhook.secret', 'cache.pages',
    ];

    private static function k(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    protected function load(): array
    {
        $data = [];
        foreach (self::KEYS as $key) {
            $data[self::k($key)] = Settings::get($key);
        }
        $data['mail__password'] = null;
        $data['webhook__secret'] = null;
        $data['cache__pages'] ??= true;
        $data['site__mode'] ??= 'blade';
        $data['mail__mailer'] ??= 'log';
        $data['seo__robots'] ??= "User-agent: *\nDisallow: /admin\nDisallow: /preview";

        return $data;
    }

    protected function store(array $data): void
    {
        $values = [];
        foreach (self::KEYS as $key) {
            if (array_key_exists(self::k($key), $data)) {
                $values[$key] = $data[self::k($key)];
            }
        }
        // Maxfiy maydonlar bo'sh qolsa, eskisi saqlanadi. Bazada shifrlangan turadi.
        foreach (['mail.password', 'webhook.secret'] as $secret) {
            if (blank($values[$secret] ?? null)) {
                unset($values[$secret]);
            } else {
                $values[$secret] = Crypt::encryptString($values[$secret]);
            }
        }
        Settings::put($values);
    }

    public function form(Schema $schema): Schema
    {
        $each = fn (string $key, string $label, ?\Closure $make = null) => Fieldset::make($label)->columnSpanFull()->columns(3)->schema(
            collect(Languages::options())->map(fn ($name, $code) => ($make ? $make(self::k($key).'.'.$code) : TextInput::make(self::k($key).'.'.$code)->maxLength(200))->label(Languages::mark($code))->validationAttribute($name))->values()->all());
        $f = fn (string $key) => self::k($key);

        return $schema->statePath('data')->components([
            Tabs::make()->persistTabInQueryString()->tabs([
                Tab::make('Sayt')->columns(2)->schema([
                    $each('site.title', 'Sayt nomi'),
                    $each('site.description', 'Sayt tavsifi'),
                    Select::make($f('site.home_id'))->label('Bosh sahifa')->searchable()->placeholder('Tanlanmagan')
                        ->options(fn () => Entry::with('translations')->where('type', 'page')->get()->mapWithKeys(fn ($e) => [$e->id => $e->label()])),
                    Select::make($f('site.timezone'))->label('Vaqt mintaqasi')->searchable()->required()->options(fn () => array_combine(timezone_identifiers_list(), timezone_identifiers_list())),
                    MediaSelect::make($f('site.logo_id'))->label('Logotip'),
                    MediaSelect::make($f('site.logo_dark_id'))->label('Logotip, to\'q fon uchun'),
                    MediaSelect::make($f('site.favicon_id'))->label('Favicon'),
                ]),
                Tab::make('Aloqa')->columns(2)->schema([
                    TextInput::make($f('org.legal_name'))->label('Tashkilotning rasmiy nomi')->maxLength(200),
                    TextInput::make($f('org.phone'))->label('Telefon')->tel()->maxLength(60),
                    TextInput::make($f('org.email'))->label('Ochiq email')->email(),
                    TextInput::make($f('contact.recipient'))->label('Arizalar keladigan email')->email()->helperText('Saytda ko\'rinmaydi'),
                    $each('org.address', 'Manzil'),
                    Repeater::make($f('org.socials'))->label('Ijtimoiy tarmoqlar')->columnSpanFull()->defaultItems(0)->columns(2)->addActionLabel('Qo\'shish')->schema([
                        TextInput::make('name')->label('Nomi')->required()->maxLength(60), TextInput::make('url')->label('Havola')->url()->required(),
                    ]),
                ]),
                Tab::make('SEO')->columns(2)->schema([
                    Toggle::make($f('seo.discourage'))->label('Saytni qidiruvdan butunlay yopish')->helperText('Sayt tayyor bo\'lguncha yoqib turing, keyin albatta o\'chiring.')->columnSpanFull(),
                    $each('seo.template.page', 'Title shabloni: sahifalar. {title}, {site}, {tagline} ishlatiladi', fn ($n) => TextInput::make($n)->placeholder('{title} | {site}')->maxLength(200)),
                    $each('seo.template.post', 'Title shabloni: postlar', fn ($n) => TextInput::make($n)->placeholder('{title} | {site}')->maxLength(200)),
                    $each('seo.template.case', 'Title shabloni: keys-stadilar', fn ($n) => TextInput::make($n)->placeholder('{title} | {site}')->maxLength(200)),
                    $each('seo.template.vacancy', 'Title shabloni: vakansiyalar', fn ($n) => TextInput::make($n)->placeholder('{title} | {site}')->maxLength(200)),
                    $each('seo.template.archive', 'Title shabloni: bo\'lim ro\'yxatlari', fn ($n) => TextInput::make($n)->placeholder('{title} | {site}')->maxLength(200)),
                    MediaSelect::make($f('seo.default_media_id'))->label('Ijtimoiy tarmoqlar uchun standart rasm'),
                    Textarea::make($f('seo.robots'))->label('robots.txt')->rows(5)->maxLength(5000)->helperText('Sitemap qatori o\'zi qo\'shiladi.')->extraInputAttributes(['class' => 'cms-mono']),
                ]),
                Tab::make('Pochta')->columns(2)->schema([
                    Select::make($f('mail.mailer'))->label('Yuborish usuli')->live()->selectablePlaceholder(false)->options(['log' => 'Yuborilmasin (jurnalga yoziladi)', 'smtp' => 'SMTP', 'sendmail' => 'Hosting pochtasi (sendmail)']),
                    TextInput::make($f('mail.from'))->label('Kimdan (email)')->email(),
                    TextInput::make($f('mail.host'))->label('SMTP host')->visible(fn (Get $get) => $get($f('mail.mailer')) === 'smtp')->required(),
                    TextInput::make($f('mail.port'))->label('Port')->numeric()->placeholder('587')->visible(fn (Get $get) => $get($f('mail.mailer')) === 'smtp')->required()->helperText('465 tanlansa, TLS darhol yoqiladi'),
                    TextInput::make($f('mail.username'))->label('Foydalanuvchi')->visible(fn (Get $get) => $get($f('mail.mailer')) === 'smtp')->autocomplete('off'),
                    TextInput::make($f('mail.password'))->label('Parol')->password()->autocomplete('new-password')->visible(fn (Get $get) => $get($f('mail.mailer')) === 'smtp')
                        ->placeholder(fn () => Settings::get('mail.password') ? 'Saqlangan, o\'zgartirish uchun yozing' : ''),
                ]),
                Tab::make('Headless')->columns(2)->schema([
                    Select::make($f('site.mode'))->label('Sayt rejimi')->live()->selectablePlaceholder(false)->options(['blade' => 'Blade tema (sayt shu yerda)', 'headless' => 'Headless (sayt Next.js yoki React\'da)'])
                        ->helperText('Bir vaqtda bitta rejim: kontent ikki manzilda takrorlanmasin.'),
                    TextInput::make($f('site.headless_url'))->label('Tashqi sayt manzili')->url()->placeholder('https://example.com')->required(fn (Get $get) => $get($f('site.mode')) === 'headless')
                        ->visible(fn (Get $get) => $get($f('site.mode')) === 'headless'),
                    TextInput::make($f('site.preview_path'))->label('Qoralamani ko\'rish yo\'li')->placeholder('/api/preview')->startsWith('/')
                        ->visible(fn (Get $get) => $get($f('site.mode')) === 'headless')->helperText('Tashqi saytda qoralamani ochadigan manzil, unga ?token= qo\'shiladi'),
                    TextInput::make($f('webhook.url'))->label('Webhook manzili')->url()->helperText('Kontent o\'zgarganda POST so\'rov yuboriladi'),
                    TextInput::make($f('webhook.secret'))->label('Webhook maxfiy so\'zi')->password()->revealable()->minLength(16)->autocomplete('off')
                        ->placeholder(fn () => Settings::get('webhook.secret') ? 'Saqlangan, o\'zgartirish uchun yozing' : '')->helperText('X-Cms-Signature sarlavhasidagi HMAC-SHA256 imzo uchun, kamida 16 belgi'),
                ]),
                Tab::make('Tezlik')->schema([
                    Toggle::make($f('cache.pages'))->label('Tayyor sahifalar keshi')->helperText('Sayt tezroq ochiladi. Kontent o\'zgarsa, kesh o\'zi yangilanadi.'),
                ]),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testMail')->label('Sinov xatini yuborish')->color('gray')->icon(Heroicon::OutlinedPaperAirplane)
                ->schema([TextInput::make('to')->label('Qayerga')->email()->required()->default(auth()->user()->email)])
                ->modalDescription('Saqlangan pochta sozlamalari ishlatiladi.')
                ->action(function (array $data) {
                    AppServiceProvider::applySettings();
                    try {
                        Mail::raw('Pochta sozlamalari ishlayapti.', fn ($m) => $m->to($data['to'])->subject('CMS: sinov xati'));
                        Notification::make()->success()->title(config('mail.default') === 'log' ? 'Xat jurnalga yozildi, pochta yuborish yoqilmagan' : 'Xat yuborildi')->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('Yuborilmadi')->body(Str::limit(mb_scrub($e->getMessage()), 300))->persistent()->send();
                    }
                }),
        ];
    }
}
