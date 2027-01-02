<?php

namespace App\Filament\Pages;

use App\Cms\Languages;
use App\Cms\Media\MediaService;
use App\Cms\PageCache;
use App\Cms\Settings;
use App\Filament\Support\MediaSelect;
use App\Filament\Support\SettingsPage;
use App\Models\Entry;
use App\Models\Media;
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
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Livewire\Attributes\Renderless;
use Throwable;
use UnitEnum;

class SiteSettings extends SettingsPage
{
    protected static ?string $slug = 'settings';

    protected static ?string $title = 'Umumiy sozlamalar';

    protected static ?string $navigationLabel = 'Umumiy';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Sozlamalar';

    protected static ?int $navigationSort = 1;

    /** Formadagi "__" bazadagi "." ga mos: Filament nuqtani ichma-ich massiv deb o'qiydi. */
    private const KEYS = [
        'site.title', 'site.description', 'site.timezone', 'site.home_id', 'site.logo_id', 'site.logo_dark_id', 'site.favicon_id',
        'org.legal_name', 'org.email', 'org.phone', 'org.address', 'org.socials', 'contact.recipient',
        'seo.discourage', 'seo.robots', 'seo.default_media_id', 'seo.template.page', 'seo.template.post', 'seo.template.archive',
        'mail.mailer', 'mail.host', 'mail.port', 'mail.username', 'mail.password', 'mail.from',
        'site.mode', 'site.headless_url', 'site.preview_path', 'webhook.url', 'webhook.secret', 'cache.pages',
        'media.optimize', 'media.quality', 'media.max_width', 'media.small', 'media.medium', 'media.large', 'media.lazy', 'perf.lazy_iframes',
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
        foreach (['cache__pages', 'media__optimize', 'media__lazy', 'perf__lazy_iframes'] as $on) {
            $data[$on] ??= true;
        }
        [$data['media__small'], $data['media__medium'], $data['media__large']] = [...MediaService::widths(), null, null];
        $data['media__quality'] ??= 82;
        $data['media__max_width'] ??= 2560;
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
        $optimize = fn (Get $get) => (bool) $get($f('media.optimize'));
        $size = fn (string $key, string $label) => TextInput::make($f($key))->label($label)->integer()->minValue(160)->maxValue(4000)->required()->suffix('px')
            ->validationMessages(['gt' => 'Oldingi o\'lchamdan katta bo\'lsin.']);

        return $schema->statePath('data')->components([
            Tabs::make()->persistTabInQueryString()->tabs([
                Tab::make('Sayt')->columns(2)->schema([
                    $each('site.title', 'Sayt nomi'),
                    $each('site.description', 'Sayt tavsifi'),
                    Select::make($f('site.home_id'))->label('Bosh sahifa')->searchable()->placeholder('Tanlanmagan')
                        ->options(fn () => Entry::with('translations')->where('type', 'page')->get()->mapWithKeys(fn ($e) => [$e->id => $e->label()])),
                    Select::make($f('site.timezone'))->label('Vaqt mintaqasi')->searchable()->required()->options(fn () => array_combine(timezone_identifiers_list(), timezone_identifiers_list())),
                    MediaSelect::make($f('site.logo_id'))->label('Logotip'),
                    MediaSelect::make($f('site.logo_dark_id'))->label('Logotip, qorong\'i mavzu'),
                    MediaSelect::make($f('site.favicon_id'))->label('Favicon'),
                ]),
                Tab::make('Aloqa')->columns(2)->schema([
                    TextInput::make($f('org.legal_name'))->label('Yuridik nomi')->maxLength(200),
                    TextInput::make($f('org.phone'))->label('Telefon')->tel()->maxLength(60),
                    TextInput::make($f('org.email'))->label('Ochiq email')->email(),
                    TextInput::make($f('contact.recipient'))->label('Arizalar uchun email')->email()->helperText('Saytda ko\'rinmaydi'),
                    $each('org.address', 'Manzil'),
                    Repeater::make($f('org.socials'))->label('Ijtimoiy tarmoqlar')->columnSpanFull()->defaultItems(0)->columns(2)->addActionLabel('Qo\'shish')->schema([
                        TextInput::make('name')->label('Nomi')->required()->maxLength(60), TextInput::make('url')->label('Havola')->url()->required(),
                    ]),
                ]),
                Tab::make('SEO')->columns(2)->schema([
                    Toggle::make($f('seo.discourage'))->label('Saytni qidiruvdan yopish')->helperText('Yoqilsa, butun sayt noindex bo\'ladi.')->columnSpanFull(),
                    $each('seo.template.page', 'Title: sahifalar. O\'zgaruvchilar: {title}, {site}, {tagline}', fn ($n) => TextInput::make($n)->placeholder('{title} | {site}')->maxLength(200)),
                    $each('seo.template.post', 'Title: postlar', fn ($n) => TextInput::make($n)->placeholder('{title} | {site}')->maxLength(200)),
                    $each('seo.template.archive', 'Title: bo\'lim ro\'yxatlari', fn ($n) => TextInput::make($n)->placeholder('{title} | {site}')->maxLength(200)),
                    MediaSelect::make($f('seo.default_media_id'))->label('Standart OG rasm'),
                    Textarea::make($f('seo.robots'))->label('robots.txt')->rows(5)->maxLength(5000)->helperText('Sitemap avtomatik qo\'shiladi.')->extraInputAttributes(['class' => 'cms-mono']),
                ]),
                Tab::make('Pochta')->columns(2)->schema([
                    Select::make($f('mail.mailer'))->label('Yuborish usuli')->live()->selectablePlaceholder(false)->options(['log' => 'O\'chiq (faqat jurnal)', 'smtp' => 'SMTP', 'sendmail' => 'Hosting pochtasi (sendmail)']),
                    TextInput::make($f('mail.from'))->label('Kimdan (email)')->email()->required(fn (Get $get) => $get($f('mail.mailer')) !== 'log' && blank($get($f('org.email'))))
                        ->helperText('Bo\'sh bo\'lsa, Aloqa bo\'limidagi ochiq email ishlatiladi'),
                    TextInput::make($f('mail.host'))->label('SMTP host')->visible(fn (Get $get) => $get($f('mail.mailer')) === 'smtp')->required(),
                    TextInput::make($f('mail.port'))->label('Port')->integer()->minValue(1)->maxValue(65535)->placeholder('587')->visible(fn (Get $get) => $get($f('mail.mailer')) === 'smtp')->required()->helperText('465: SMTPS, 587: STARTTLS'),
                    TextInput::make($f('mail.username'))->label('Foydalanuvchi')->visible(fn (Get $get) => $get($f('mail.mailer')) === 'smtp')->autocomplete('off'),
                    TextInput::make($f('mail.password'))->label('Parol')->password()->autocomplete('new-password')->visible(fn (Get $get) => $get($f('mail.mailer')) === 'smtp')
                        ->placeholder(fn () => Settings::get('mail.password') ? 'Saqlangan' : ''),
                ]),
                Tab::make('Headless')->columns(2)->schema([
                    Select::make($f('site.mode'))->label('Sayt rejimi')->live()->selectablePlaceholder(false)->options(['blade' => 'Blade tema', 'headless' => 'Headless (Next.js, React)']),
                    TextInput::make($f('site.headless_url'))->label('Tashqi sayt manzili')->url()->placeholder('https://example.com')->required(fn (Get $get) => $get($f('site.mode')) === 'headless')
                        ->visible(fn (Get $get) => $get($f('site.mode')) === 'headless'),
                    TextInput::make($f('site.preview_path'))->label('Preview yo\'li')->placeholder('/api/preview')->startsWith('/')
                        ->visible(fn (Get $get) => $get($f('site.mode')) === 'headless')->helperText('?token= avtomatik qo\'shiladi'),
                    TextInput::make($f('webhook.url'))->label('Webhook URL')->url()->helperText('Kontent o\'zgarganda POST yuboriladi'),
                    TextInput::make($f('webhook.secret'))->label('Webhook kaliti')->password()->revealable()->minLength(16)->autocomplete('off')
                        ->placeholder(fn () => Settings::get('webhook.secret') ? 'Saqlangan' : '')->helperText('X-Cms-Signature (HMAC-SHA256), kamida 16 belgi'),
                ]),
                Tab::make('Media')->schema([
                    Section::make('Rasmlarni siqish')->compact()->columns(['default' => 1, 'md' => 2])->schema([
                        Toggle::make($f('media.optimize'))->label('Yuklanganda avtomatik siqish')->live()->columnSpanFull()
                            ->helperText('Katta rasm kichraytiriladi, yengil WebP nusxalari yaratiladi.'),
                        TextInput::make($f('media.quality'))->label('Sifat')->integer()->minValue(50)->maxValue(95)->required()->suffix('%')->helperText('Kichik son yengil fayl beradi. Tavsiya: 82')->visible($optimize),
                        TextInput::make($f('media.max_width'))->label('Eng katta kenglik')->integer()->minValue(1200)->maxValue(6000)->required()->suffix('px')->helperText('Bundan keng rasm shu o\'lchamgacha kichrayadi.')->visible($optimize),
                    ]),
                    Section::make('Nusxa o\'lchamlari')->compact()->description('Telefon kichik nusxani, katta ekran katta nusxani yuklaydi.')->columns(['default' => 1, 'md' => 3])->visible($optimize)->schema([
                        $size('media.small', 'Kichik'), $size('media.medium', 'O\'rta')->gt($f('media.small')), $size('media.large', 'Katta')->gt($f('media.medium')),
                    ]),
                    Section::make('Ko\'rsatish')->compact()->schema([
                        Toggle::make($f('media.lazy'))->label('Rasmlarni kechiktirib yuklash')->helperText('Ekrandan pastdagi rasm unga yaqinlashganda yuklanadi.'),
                    ]),
                    View::make('filament.media-storage'),
                ]),
                Tab::make('Tezlik')->schema([
                    Toggle::make($f('cache.pages'))->label('Sahifalar keshi')->helperText('Kontent o\'zgarsa, avtomatik yangilanadi.'),
                    Toggle::make($f('perf.lazy_iframes'))->label('Video va xaritalarni kechiktirib yuklash')->helperText('YouTube va xaritalar unga yaqinlashganda yuklanadi.'),
                ]),
            ]),
        ]);
    }

    /** @return array<string, string> */
    public function mediaStats(): array
    {
        $free = function_exists('disk_free_space') ? @disk_free_space(public_path()) : false;

        return array_filter([
            'Fayllar' => Media::count().' ta, '.Number::fileSize((int) Media::sum('size'), maxPrecision: 1),
            'Diskda bo\'sh joy' => $free ? Number::fileSize($free, maxPrecision: 1) : '',
            'Yuklash chegarasi' => 'bitta fayl '.ini_get('upload_max_filesize'),
        ]);
    }

    /**
     * Eski rasmlarni bo'lib-bo'lib qayta ishlaydi: har so'rov bir necha soniya, hosting chegarasiga yetmaydi.
     *
     * @return array{last: int, done: int, left: int}
     */
    #[Renderless]
    public function rebuildImages(int $after): array
    {
        abort_unless((bool) Settings::get('media.optimize', true), 403);
        $query = fn (int $id) => Media::where('id', '>', $id)->whereIn('mime', ['image/jpeg', 'image/png', 'image/webp'])->orderBy('id');
        $until = microtime(true) + (int) config('cms.step_seconds');
        $done = 0;
        do {
            if (! $media = $query($after)->first()) {
                break;
            }
            app(MediaService::class)->rebuild($media);
            $after = $media->id;
            $done++;
        } while (microtime(true) < $until);
        $left = $query($after)->count();
        $left || PageCache::flush();

        return ['last' => $after, 'done' => $done, 'left' => $left];
    }

    /** Pochta serverining inglizcha javobi oldiga nima qilish kerakligini yozadi. */
    public static function mailHint(string $error): string
    {
        $hint = match (true) {
            (bool) preg_match('/authenticat|\b535\b|credentials/i', $error) => 'Foydalanuvchi nomi yoki parol noto\'g\'ri.',
            (bool) preg_match('/getaddrinfo|could not be established|refused|timed out|No such host/i', $error) => 'Serverga ulanib bo\'lmadi. Host va portni tekshiring.',
            (bool) preg_match('/certificate|\bSSL\b|\bTLS\b/i', $error) => 'Xavfsiz ulanish o\'rnatilmadi. Portni tekshiring.',
            default => 'Pochta serveri xatni qabul qilmadi.',
        };

        return $hint.' '.Str::limit(mb_scrub($error), 220);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testMail')->label('Sinov xati')->color('gray')->icon(Heroicon::OutlinedPaperAirplane)
                ->schema([TextInput::make('to')->label('Email')->email()->required()->default(auth()->user()->email)])
                ->modalDescription('Saqlangan sozlamalar ishlatiladi.')->modalSubmitActionLabel('Yuborish')->modalWidth('md')
                ->action(function (array $data) {
                    AppServiceProvider::applySettings();
                    try {
                        Mail::raw('Pochta sozlamalari ishlayapti.', fn ($m) => $m->to($data['to'])->subject('CMS: sinov xati'));
                        Notification::make()->success()->title(config('mail.default') === 'log' ? 'Pochta o\'chiq, xat jurnalga yozildi' : 'Xat yuborildi')->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('Yuborilmadi')->body(self::mailHint($e->getMessage()))->persistent()->send();
                    }
                }),
        ];
    }
}
