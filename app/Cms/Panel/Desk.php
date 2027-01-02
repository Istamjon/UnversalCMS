<?php

namespace App\Cms\Panel;

use App\Cms\Languages;
use App\Cms\Settings;
use App\Cms\System\BackupService;
use App\Enums\EntryType;
use App\Enums\Status;
use App\Filament\Pages\Backups;
use App\Filament\Pages\SiteSettings;
use App\Filament\Pages\SystemHealth;
use App\Filament\Resources\CaseStudies\CaseStudyResource;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Filament\Support\EntryResource;
use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\FormSubmission;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Asosiy paneldagi ishlar. Har kim faqat o'zi ocha oladigan narsani ko'radi: rol, mualliflik va til cheklovi hisobga olinadi.
 */
class Desk
{
    public const LIMIT = 5;

    /** Zaxira nusxa shuncha kundan eski bo'lsa, ogohlantiriladi. */
    private const BACKUP_DAYS = 30;

    /** @var list<string> */
    private array $locales;

    public function __construct(private User $user)
    {
        $this->locales = array_values(array_filter(Languages::codes(), fn (string $c) => $user->canUseLocale($c)));
    }

    /** @return class-string<EntryResource> */
    public static function resource(EntryType $type): string
    {
        return match ($type) {
            EntryType::Page => PageResource::class,
            EntryType::Post => PostResource::class,
            EntryType::CaseStudy => CaseStudyResource::class,
            EntryType::Job => JobResource::class,
        };
    }

    public static function editUrl(EntryTranslation $t): string
    {
        return static::resource($t->type)::getUrl('edit', ['record' => $t->entry_id, 'lang' => $t->locale]);
    }

    /** @return list<EntryType> */
    public function types(): array
    {
        return array_values(array_filter(EntryType::active(), fn (EntryType $t) => $this->user->allows('content.view', $t)));
    }

    /** Foydalanuvchi ocha oladigan yozuvlar. $write: matnni o'zi yozadiganlari, SEO roli kirmaydi. */
    private function entries(bool $write = false): Builder
    {
        $types = fn (string $ability) => array_map(fn (EntryType $t) => $t->value, array_filter(EntryType::active(), fn (EntryType $t) => $this->user->allows($ability, $t)));
        $all = array_unique([...$types('content.edit'), ...($write ? [] : $types('seo.edit'))]);

        return Entry::query()->where(fn (Builder $q) => $q->whereIn('type', $all)
            ->orWhere(fn (Builder $w) => $w->whereIn('type', $types('content.own'))->where('user_id', $this->user->id)));
    }

    private function texts(bool $mine = false): Builder
    {
        return EntryTranslation::with('entry')->whereIn('locale', $this->locales)
            ->whereIn('entry_id', $this->entries()->when($mine, fn (Builder $q) => $q->where('user_id', $this->user->id))->select('id'));
    }

    /** @return list<EntryType> */
    private function publishes(bool $can): array
    {
        return array_values(array_filter($this->types(), fn (EntryType $t) => $this->user->allows('content.publish', $t) === $can && ($can || $this->user->allows('content.own', $t))));
    }

    /**
     * Kutayotgan ishlar: har birida jami soni, oxirgi bir nechtasi va to'liq ro'yxatga havolalar.
     *
     * @return array<string, array{label: string, count: int, rows: list<array<string, mixed>>, links: list<array{label: string, count: int, url: string}>}>
     */
    public function queues(): array
    {
        $out = [];
        if ($this->user->allows('submissions.manage')) {
            $new = FormSubmission::where('status', 'new');
            $count = $new->count();
            $out['submissions'] = ['label' => __('Yangi arizalar'), 'count' => $count,
                'links' => $count ? [['label' => __('Hammasi'), 'count' => $count, 'url' => SubmissionResource::getUrl('index', ['filters' => ['status' => ['value' => 'new']]])]] : [],
                'rows' => $new->latest('id')->limit(self::LIMIT)->get()->map(fn (FormSubmission $s) => [
                    'title' => $s->name, 'text' => Str::limit((string) $s->message, 70), 'at' => $s->created_at,
                    'url' => SubmissionResource::getUrl('index', ['tableAction' => 'read', 'tableActionRecord' => $s->id]),
                ])->all()];
        }
        if ($types = $this->publishes(true)) {
            $out['review'] = $this->textQueue(__('Tekshiruvda'), $types, Status::Review, false);
        }
        if ($types = $this->publishes(false)) {
            $out['drafts'] = $this->textQueue(__('Qoralamalarim'), $types, Status::Draft, true);
            $out['sent'] = $this->textQueue(__('Tekshiruvga yuborganim'), $types, Status::Review, true);
        }
        if ($this->locales && array_filter($this->types(), fn (EntryType $t) => $this->user->allows('content.own', $t))) {
            $out['missing'] = $this->missing();
        }

        return $out;
    }

    /** @param list<EntryType> $types */
    private function textQueue(string $label, array $types, Status $status, bool $mine): array
    {
        $query = $this->texts($mine)->where('status', $status->value)->whereIn('type', array_map(fn (EntryType $t) => $t->value, $types));

        // Ro'yxatda yozuvlar sanaladi: bir yozuvning ikki tildagi matni bitta
        $links = $this->links($query, $this->filters($status->value, $mine), 'entry_id');

        return ['label' => $label, 'count' => array_sum(array_column($links, 'count')), 'links' => $links,
            'rows' => $query->latest('updated_at')->limit(self::LIMIT)->get()->map(fn (EntryTranslation $t) => [
                'title' => $t->title, 'text' => $t->type->label(), 'at' => $t->updated_at, 'locale' => $t->locale, 'url' => static::editUrl($t),
            ])->all()];
    }

    private function missing(): array
    {
        $query = $this->entries(true)->where(function (Builder $q) {
            foreach ($this->locales as $code) {
                $q->orWhereDoesntHave('translations', fn ($t) => $t->where('locale', $code));
            }
        });
        $links = $this->links($query, $this->filters('missing', false));

        return ['label' => __('Tarjima kutmoqda'), 'count' => array_sum(array_column($links, 'count')), 'links' => $links,
            'rows' => $query->with('translations')->latest('updated_at')->limit(self::LIMIT)->get()->map(fn (Entry $e) => [
                'title' => $e->label(), 'text' => $e->type->label(), 'at' => null,
                'add' => array_map(fn (string $c) => ['locale' => $c, 'url' => static::resource($e->type)::getUrl('edit', ['record' => $e, 'lang' => $c])],
                    array_values(array_diff($this->locales, $e->translations->pluck('locale')->all()))),
            ])->all()];
    }

    /** To'liq ro'yxat ham xuddi shu ishlarni ko'rsatsin. */
    private function filters(string $status, bool $mine): array
    {
        return ['filters' => ['translation' => ['status' => $status, ...(count($this->locales) === 1 ? ['locale' => $this->locales[0]] : [])], ...($mine ? ['mine' => ['isActive' => 'true']] : [])]];
    }

    private function links(Builder $query, array $params, string $key = 'id'): array
    {
        $counts = (clone $query)->toBase()->selectRaw("type, count(distinct {$key}) as total")->groupBy('type')->pluck('total', 'type');
        $links = [];
        foreach ($this->types() as $type) {
            if ($n = (int) ($counts[$type->value] ?? 0)) {
                $links[] = ['label' => $type->plural(), 'count' => $n, 'url' => static::resource($type)::getUrl('index', $this->user->allows('content.edit', $type) ? $params : array_replace_recursive($params, ['filters' => ['mine' => ['isActive' => 'true']]]))];
            }
        }

        return $links;
    }

    /** Oxirgi o'zgarishlar. */
    public function recent(int $limit = 6)
    {
        return $this->texts()->latest('updated_at')->limit($limit)->get();
    }

    /**
     * Har tur uchun jami yozuvlar va har tilda nechtasi hozir saytda ko'rinadi. Rejadagisi kirmaydi.
     *
     * @return list<array{type: EntryType, total: int, live: array<string, int>}>
     */
    public function published(): array
    {
        $totals = Entry::selectRaw('type, count(*) as total')->groupBy('type')->toBase()->pluck('total', 'type');
        $live = EntryTranslation::live()->selectRaw('type, locale, count(*) as total')->groupBy('type', 'locale')->toBase()->get();

        return array_map(fn (EntryType $type) => [
            'type' => $type, 'total' => (int) ($totals[$type->value] ?? 0),
            'live' => collect(Languages::codes())->mapWithKeys(fn (string $c) => [$c => (int) $live->where('type', $type->value)->where('locale', $c)->sum('total')])->all(),
        ], $this->types());
    }

    /** Sayt holati, faqat sozlamalarni boshqaradiganlar uchun. @return list<array{label: string, value: string, state: 'ok'|'warn'|'bad', url: string}> */
    public function health(): array
    {
        if (! $this->user->allows('settings.manage')) {
            return [];
        }
        $rows = [];
        if (Backups::canAccess()) {
            $last = app(BackupService::class)->all()[0]['time'] ?? null;
            $at = $last ? Carbon::createFromTimestamp($last) : null;
            $failed = Failures::last(Failures::BACKUP);
            $rows[] = ['label' => __('Zaxira nusxa'), 'value' => $failed ? __('Oxirgisi olinmadi') : ($at ? $at->diffForHumans() : __('Hali olinmagan')),
                'state' => $failed ? 'bad' : ($at?->gt(now()->subDays(self::BACKUP_DAYS)) ? 'ok' : 'warn'), 'url' => Backups::getUrl()];
        }
        $failed = Failures::last(Failures::MAIL);
        $rows[] = ['label' => __('Pochta'), 'value' => $failed ? __('Oxirgi xat yuborilmadi') : ($this->mailWorks() ? __('Yoqilgan') : __('O\'chiq')),
            'state' => $failed ? 'bad' : ($this->mailWorks() ? 'ok' : 'warn'), 'url' => SiteSettings::getUrl(['tab' => 'mail'])];
        if (Failures::last(Failures::WEBHOOK)) {
            $rows[] = ['label' => __('Webhook'), 'value' => __('Yetib bormadi'), 'state' => 'bad', 'url' => SiteSettings::getUrl(['tab' => 'headless'])];
        }
        if (Failures::last(Failures::TELEGRAM)) {
            $rows[] = ['label' => __('Telegram'), 'value' => __('Yetib bormadi'), 'state' => 'bad', 'url' => SiteSettings::getUrl(['tab' => 'telegram'])];
        }
        $bad = Notices::badChecks();
        $free = @disk_free_space(base_path());
        $rows[] = ['label' => __('Hosting'), 'value' => $bad ? implode(', ', array_map(fn ($l) => __($l), $bad)) : ($free === false ? __('Joyida') : __('Joyida, :value GB bo\'sh', ['value' => round($free / 1024 ** 3, 1)])),
            'state' => $bad ? 'bad' : 'ok', 'url' => SystemHealth::getUrl()];

        return $rows;
    }

    private function mailWorks(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null], true);
    }

    /** Yangi saytni ishga tushirish qadamlari. Hammasi bajarilsa yoki yashirilsa, bo'sh. @return list<array{label: string, done: bool, url: string}> */
    public function setup(): array
    {
        if (! $this->user->allows('settings.manage') || Preferences::get($this->user, 'setup_hidden')) {
            return [];
        }
        $menu = Menu::where('location', 'header')->first();
        $steps = [
            ['label' => __('Logotipni yuklang'), 'done' => (bool) Settings::get('site.logo_id'), 'url' => SiteSettings::getUrl()],
            ['label' => __('Telefon yoki emailni yozing'), 'done' => Settings::get('org.phone') || Settings::get('org.email'), 'url' => SiteSettings::getUrl(['tab' => 'contact'])],
            ['label' => __('Birinchi sahifani nashr qiling'), 'done' => EntryTranslation::live()->where('type', EntryType::Page->value)->exists(), 'url' => PageResource::getUrl('create')],
            ['label' => __('Menyuni tuzing'), 'done' => (bool) $menu?->items, 'url' => $menu ? MenuResource::getUrl('edit', ['record' => $menu]) : MenuResource::getUrl()],
            ['label' => __('Pochtani ulang'), 'done' => $this->mailWorks(), 'url' => SiteSettings::getUrl(['tab' => 'mail'])],
        ];

        return array_filter($steps, fn (array $s) => ! $s['done']) ? $steps : [];
    }
}
