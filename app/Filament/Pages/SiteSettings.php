<?php

namespace App\Filament\Pages;

use App\Cms\Forms\TelegramBot;
use App\Cms\Media\MediaService;
use App\Cms\PageCache;
use App\Cms\Panel\Failures;
use App\Cms\Settings;
use App\Enums\EntryType;
use App\Filament\Support\InLanguage;
use App\Filament\Support\MediaSelect;
use App\Filament\Support\SettingsPage;
use App\Models\Entry;
use App\Models\Media;
use App\Providers\AppServiceProvider;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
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
        'site.title', 'site.description', 'site.timezone', 'site.home_id', 'site.logo_id', 'site.logo_dark_id', 'site.favicon_id', 'search.enabled',
        'org.legal_name', 'org.email', 'org.phone', 'org.address', 'org.socials', 'contact.recipient',
        'seo.discourage', 'seo.default_media_id', 'seo.template.page', 'seo.template.post', 'seo.template.case', 'seo.template.vacancy', 'seo.template.archive',
        'mail.mailer', 'mail.host', 'mail.port', 'mail.username', 'mail.password', 'mail.from', 'telegram.token', 'telegram.chats', 'telegram.api',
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
        $data['telegram__token'] = null;
        foreach (['search__enabled', 'cache__pages', 'media__optimize', 'media__lazy', 'perf__lazy_iframes'] as $on) {
            $data[$on] ??= true;
        }
        [$data['media__small'], $data['media__medium'], $data['media__large']] = [...MediaService::widths(), null, null];
        $data['media__quality'] ??= 82;
        $data['media__max_width'] ??= 2560;
        $data['site__mode'] ??= 'blade';
        $data['mail__mailer'] ??= 'log';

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
        foreach (['mail.password', 'webhook.secret', 'telegram.token'] as $secret) {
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
        $each = fn (string $key, string $label, string $placeholder = '') => InLanguage::fieldset($label,
            fn (string $code) => TextInput::make(self::k($key).'.'.$code)->maxLength(200)->placeholder($placeholder))->columns(3);
        $f = fn (string $key) => self::k($key);
        $optimize = fn (Get $get) => (bool) $get($f('media.optimize'));
        $size = fn (string $key, string $label) => TextInput::make($f($key))->label($label)->integer()->minValue(160)->maxValue(4000)->required()->suffix('px')
            ->validationMessages(['gt' => __('Oldingi o\'lchamdan katta bo\'lsin.')]);

        return $schema->statePath('data')->components([
            Tabs::make()->persistTabInQueryString()->tabs([
                Tab::make(__('Sayt'))->id('site')->columns(2)->schema([
                    $each('site.title', __('Sayt nomi')),
                    $each('site.description', __('Sayt tavsifi')),
                    Select::make($f('site.home_id'))->label(__('Bosh sahifa'))->searchable()->placeholder(__('Tanlanmagan'))
                        ->options(fn () => Entry::with('translations')->where('type', 'page')->get()->mapWithKeys(fn ($e) => [$e->id => $e->label()])),
                    Select::make($f('site.timezone'))->label(__('Vaqt mintaqasi'))->searchable()->required()->options(fn () => array_combine(timezone_identifiers_list(), timezone_identifiers_list())),
                    MediaSelect::make($f('site.logo_id'))->label(__('Logotip')),
                    MediaSelect::make($f('site.logo_dark_id'))->label(__('Logotip, qorong\'i mavzu')),
                    MediaSelect::make($f('site.favicon_id'))->label(__('Favicon')),
                    Toggle::make($f('search.enabled'))->label(__('Saytda qidiruv'))->helperText(__('Sayt boshida qidiruv belgisi chiqadi. Noindex sahifalar topilmaydi.')),
                ]),
                Tab::make(__('Aloqa'))->id('contact')->columns(2)->schema([
                    TextInput::make($f('org.legal_name'))->label(__('Yuridik nomi'))->maxLength(200),
                    TextInput::make($f('org.phone'))->label(__('Telefon'))->tel()->maxLength(60),
                    TextInput::make($f('org.email'))->label(__('Ochiq email'))->email(),
                    TextInput::make($f('contact.recipient'))->label(__('Arizalar uchun email'))->email()->helperText(__('Saytda ko\'rinmaydi')),
                    $each('org.address', __('Manzil')),
                    Repeater::make($f('org.socials'))->label(__('Ijtimoiy tarmoqlar'))->columnSpanFull()->defaultItems(0)->columns(2)->addActionLabel(__('Qo\'shish'))->schema([
                        TextInput::make('name')->label(__('Nomi'))->required()->maxLength(60), TextInput::make('url')->label(__('Havola'))->url()->required(),
                    ]),
                ]),
                Tab::make(__('SEO'))->id('seo')->columns(2)->schema([
                    Toggle::make($f('seo.discourage'))->label(__('Saytni qidiruvdan yopish'))->helperText(__('Yoqilsa, butun sayt noindex bo\'ladi.'))->columnSpanFull(),
                    $each('seo.template.page', __('Title: sahifalar. O\'zgaruvchilar: {title}, {site}, {tagline}'), '{title} | {site}'),
                    $each('seo.template.post', __('Title: postlar'), '{title} | {site}'),
                    $each('seo.template.case', __('Title: keys-stadilar'), '{title} | {site}')->visible(EntryType::CaseStudy->enabled()),
                    $each('seo.template.vacancy', __('Title: vakansiyalar'), '{title} | {site}')->visible(EntryType::Job->enabled()),
                    $each('seo.template.archive', __('Title: bo\'lim ro\'yxatlari'), '{title} | {site}'),
                    MediaSelect::make($f('seo.default_media_id'))->label(__('Standart OG rasm')),
                ]),
                Tab::make(__('Pochta'))->id('mail')->columns(2)->schema([
                    Select::make($f('mail.mailer'))->label(__('Yuborish usuli'))->live()->selectablePlaceholder(false)->options(['log' => __('O\'chiq (faqat jurnal)'), 'smtp' => __('SMTP'), 'sendmail' => __('Hosting pochtasi (sendmail)')]),
                    TextInput::make($f('mail.from'))->label(__('Kimdan (email)'))->email()->required(fn (Get $get) => $get($f('mail.mailer')) !== 'log' && blank($get($f('org.email'))))
                        ->helperText(__('Bo\'sh bo\'lsa, Aloqa bo\'limidagi ochiq email ishlatiladi')),
                    TextInput::make($f('mail.host'))->label(__('SMTP host'))->visible(fn (Get $get) => $get($f('mail.mailer')) === 'smtp')->required(),
                    TextInput::make($f('mail.port'))->label(__('Port'))->integer()->minValue(1)->maxValue(65535)->placeholder('587')->visible(fn (Get $get) => $get($f('mail.mailer')) === 'smtp')->required()->helperText('465: SMTPS, 587: STARTTLS'),
                    TextInput::make($f('mail.username'))->label(__('Foydalanuvchi'))->visible(fn (Get $get) => $get($f('mail.mailer')) === 'smtp'),
                    TextInput::make($f('mail.password'))->label(__('Parol'))->password()->autocomplete('new-password')->visible(fn (Get $get) => $get($f('mail.mailer')) === 'smtp')
                        ->placeholder(fn () => Settings::get('mail.password') ? __('Saqlangan') : ''),
                ]),
                Tab::make(__('Telegram'))->id('telegram')->columns(2)->schema([
                    TextInput::make($f('telegram.token'))->label(__('Bot tokeni'))->password()->revealable()->autocomplete('new-password')->helperText(__('Telegramda @BotFather ga /newbot yozing, u tokenni beradi.'))
                        ->placeholder(fn () => Settings::get('telegram.token') ? __('Saqlangan') : '')->rules([fn () => fn ($attribute, $value, $fail) => blank($value) || ! ($e = TelegramBot::tokenError(trim($value))) ?: $fail($e)]),
                    TextInput::make($f('telegram.chats'))->label(__('Chat ID'))->maxLength(300)->placeholder('123456789, -1001234567890')->helperText(__('Arizalar shu chatlarga boradi, vergul bilan ajrating. Avval botga /start yozing yoki uni guruhga qo\'shing.'))
                        ->rules([fn () => fn ($attribute, $value, $fail) => ! ($e = TelegramBot::chatsError($value)) ?: $fail($e)]),
                    TextInput::make($f('telegram.api'))->label(__('API manzili'))->url()->startsWith(['https://', 'http://'])->placeholder(TelegramBot::API)->helperText(__('Hosting Telegramni to\'sgan bo\'lsa, o\'z proksi manzilingiz. Token shu manzilga ham boradi.')),
                    Actions::make([
                        Action::make('testTelegram')->label(__('Sinov xabari'))->color('gray')->icon(Heroicon::OutlinedPaperAirplane)->action(fn (Get $get) => $this->telegram($get, false)),
                        Action::make('findChats')->label(__('Chatlarni topish'))->color('gray')->icon(Heroicon::OutlinedMagnifyingGlass)->action(fn (Get $get) => $this->telegram($get, true)),
                    ])->key('telegramButtons')->columnSpanFull(),
                    Text::make(__('Bu bot hamma formalar uchun. Har formaning "Yuborish" bo\'limida o\'chirish yoki boshqa bot qo\'yish mumkin.'))->columnSpanFull(),
                ]),
                Tab::make(__('Headless'))->id('headless')->columns(2)->schema([
                    Select::make($f('site.mode'))->label(__('Sayt rejimi'))->live()->selectablePlaceholder(false)->options(['blade' => __('Blade tema'), 'headless' => __('Headless (Next.js, React)')]),
                    TextInput::make($f('site.headless_url'))->label(__('Tashqi sayt manzili'))->url()->placeholder('https://example.com')->required(fn (Get $get) => $get($f('site.mode')) === 'headless')
                        ->visible(fn (Get $get) => $get($f('site.mode')) === 'headless'),
                    TextInput::make($f('site.preview_path'))->label(__('Preview yo\'li'))->placeholder('/api/preview')->startsWith('/')
                        ->visible(fn (Get $get) => $get($f('site.mode')) === 'headless')->helperText(__('?token= avtomatik qo\'shiladi')),
                    TextInput::make($f('webhook.url'))->label(__('Webhook URL'))->url()->helperText(__('Kontent o\'zgarganda POST yuboriladi')),
                    TextInput::make($f('webhook.secret'))->label(__('Webhook kaliti'))->password()->revealable()->minLength(16)->autocomplete('new-password')
                        ->placeholder(fn () => Settings::get('webhook.secret') ? __('Saqlangan') : '')->helperText(__('X-Cms-Signature (HMAC-SHA256), kamida 16 belgi')),
                ]),
                Tab::make(__('Media'))->id('media')->schema([
                    Section::make(__('Rasmlarni siqish'))->compact()->columns(['default' => 1, 'md' => 2])->schema([
                        Toggle::make($f('media.optimize'))->label(__('Yuklanganda avtomatik siqish'))->live()->columnSpanFull()
                            ->helperText(__('Katta rasm kichraytiriladi, yengil WebP nusxalari yaratiladi.')),
                        TextInput::make($f('media.quality'))->label(__('Sifat'))->integer()->minValue(50)->maxValue(95)->required()->suffix('%')->helperText(__('Kichik son yengil fayl beradi. Tavsiya: 82'))->visible($optimize),
                        TextInput::make($f('media.max_width'))->label(__('Eng katta kenglik'))->integer()->minValue(1200)->maxValue(6000)->required()->suffix('px')->helperText(__('Bundan keng rasm shu o\'lchamgacha kichrayadi.'))->visible($optimize),
                    ]),
                    Section::make(__('Nusxa o\'lchamlari'))->compact()->description(__('Telefon kichik nusxani, katta ekran katta nusxani yuklaydi.'))->columns(['default' => 1, 'md' => 3])->visible($optimize)->schema([
                        $size('media.small', __('Kichik')), $size('media.medium', __('O\'rta'))->gt($f('media.small')), $size('media.large', __('Katta'))->gt($f('media.medium')),
                    ]),
                    Section::make(__('Ko\'rsatish'))->compact()->schema([
                        Toggle::make($f('media.lazy'))->label(__('Rasmlarni kechiktirib yuklash'))->helperText(__('Ekrandan pastdagi rasm unga yaqinlashganda yuklanadi.')),
                    ]),
                    View::make('filament.media-storage'),
                ]),
                Tab::make(__('Tezlik'))->id('speed')->schema([
                    Toggle::make($f('cache.pages'))->label(__('Sahifalar keshi'))->helperText(__('Kontent o\'zgarsa, avtomatik yangilanadi.')),
                    Toggle::make($f('perf.lazy_iframes'))->label(__('Video va xaritalarni kechiktirib yuklash'))->helperText(__('YouTube va xaritalar unga yaqinlashganda yuklanadi.')),
                ]),
            ]),
        ]);
    }

    /** @return array<string, string> */
    public function mediaStats(): array
    {
        $free = function_exists('disk_free_space') ? @disk_free_space(public_path()) : false;

        return array_filter([
            __('Fayllar') => __(':count ta', ['count' => Media::count()]).', '.Number::fileSize((int) Media::sum('size'), maxPrecision: 1),
            __('Diskda bo\'sh joy') => $free ? Number::fileSize($free, maxPrecision: 1) : '',
            __('Yuklash chegarasi') => __('bitta fayl :value', ['value' => ini_get('upload_max_filesize')]),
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

    /** Maydonlarda turgan qiymat bilan, saqlamasdan sinaydi. */
    private function telegram(Get $get, bool $find): void
    {
        abort_unless(static::canAccess(), 403);
        $token = trim((string) $get(self::k('telegram.token'))) ?: TelegramBot::decrypt(Settings::get('telegram.token'));
        $chats = (string) $get(self::k('telegram.chats'));
        $bad = fn (string $text) => Notification::make()->danger()->title($find ? __('Topilmadi') : __('Yuborilmadi'))->body(e($text))->persistent()->send();
        if ($token === '' || $error = TelegramBot::tokenError($token) ?? ($find ? null : TelegramBot::chatsError($chats))) {
            $bad($error ?? __('Bot tokenini yozing.'));

            return;
        }
        $bot = new TelegramBot($token, (string) $get(self::k('telegram.api')));
        if ($find) {
            ['chats' => $found, 'error' => $error] = $bot->seen();
            if ($error || ! $found) {
                $bad($error ? TelegramBot::explain($error) : __('Hali hech kim yozmagan. Botga /start yuboring yoki uni guruhga qo\'shib, qayta bosing.'));

                return;
            }
            Notification::make()->success()->title(__('Keraklisini "Chat ID" ga yozing'))->body(new HtmlString(implode('<br>', array_map(fn (array $c) => e($c['name']).': <b>'.e($c['id']).'</b>', $found))))->persistent()->send();

            return;
        }
        if (! $list = TelegramBot::chats($chats)) {
            $bad(__('Chat ID yozing.'));

            return;
        }
        foreach ($list as $chat) {
            if ($error = $bot->send($chat, e(__('Telegram sozlamalari ishlayapti.')), 8)['error']) {
                $bad($chat.': '.TelegramBot::explain($error));

                return;
            }
        }
        Failures::clear(Failures::TELEGRAM);
        Notification::make()->success()->title(__('Sinov xabari yuborildi.'))->send();
    }

    /** Pochta serverining inglizcha javobi oldiga nima qilish kerakligini yozadi. */
    public static function mailHint(string $error): string
    {
        $hint = match (true) {
            (bool) preg_match('/authenticat|\b535\b|credentials/i', $error) => __('Foydalanuvchi nomi yoki parol noto\'g\'ri.'),
            (bool) preg_match('/getaddrinfo|could not be established|refused|timed out|No such host/i', $error) => __('Serverga ulanib bo\'lmadi. Host va portni tekshiring.'),
            (bool) preg_match('/certificate|\bSSL\b|\bTLS\b/i', $error) => __('Xavfsiz ulanish o\'rnatilmadi. Portni tekshiring.'),
            default => __('Pochta serveri xatni qabul qilmadi.'),
        };

        return $hint.' '.Str::limit(mb_scrub($error), 220);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testMail')->label(__('Sinov xati'))->color('gray')->icon(Heroicon::OutlinedPaperAirplane)
                ->schema([TextInput::make('to')->label(__('Email'))->email()->required()->default(auth()->user()->email)])
                ->modalDescription(__('Saqlangan sozlamalar ishlatiladi.'))->modalSubmitActionLabel(__('Yuborish'))->modalWidth('md')
                ->action(function (array $data) {
                    AppServiceProvider::applySettings();
                    try {
                        Mail::raw(__('Pochta sozlamalari ishlayapti.'), fn ($m) => $m->to($data['to'])->subject('CMS: sinov xati'));
                        Failures::clear(Failures::MAIL);
                        Notification::make()->success()->title(config('mail.default') === 'log' ? __('Pochta o\'chiq, xat jurnalga yozildi') : __('Xat yuborildi'))->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title(__('Yuborilmadi'))->body(self::mailHint($e->getMessage()))->persistent()->send();
                    }
                }),
        ];
    }
}
