<?php

namespace App\Cms\Content;

use App\Cms\Languages;
use App\Cms\Settings;
use App\Enums\EntryType;
use App\Models\EntryTranslation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Sayt ichidagi qidiruv. Matn yozuv saqlanganda bir marta soddalashtirilib bazaga yoziladi, tashqi xizmat kerak emas.
 * Apostrof turi, katta-kichik harf va so'z oxiridagi qo'shimcha farq qilmaydi.
 */
class Search
{
    public const SLUG = 'search';

    public const MAX = 100;

    private const WORDS = 6;

    public static function enabled(): bool
    {
        return Settings::get('search.enabled', true) !== false;
    }

    /** Qidiruv sahifasi manzili. Shu manzilda eskidan sahifa bo'lsa yoki qidiruv o'chiq bo'lsa, null. */
    public static function url(string $locale): ?string
    {
        $taken = fn () => EntryTranslation::live()->where(['type' => EntryType::Page->value, 'locale' => $locale, 'slug' => self::SLUG])->exists();

        return self::enabled() && ! $taken() ? Urls::localePrefix($locale).'/'.self::SLUG : null;
    }

    /**
     * Bazaga yoziladigan matn. Qidiruvdan yopilgan (noindex) sahifa saytning o'z qidiruvida ham chiqmaydi.
     *
     * @return array{search_title: ?string, search_text: ?string}
     */
    public static function index(string $title, ?string $excerpt, ?array $blocks, ?array $fields, ?array $seo): array
    {
        if (str_contains((string) ($seo['robots'] ?? ''), 'noindex')) {
            return ['search_title' => null, 'search_text' => null];
        }
        $extra = implode(' ', array_filter($fields ?? [], 'is_string'));
        $text = ContentText::normal(implode(' ', [$title, $excerpt, implode(' ', (array) ($seo['keywords'] ?? [])), $extra, ContentText::of($blocks)->plain()]));

        return ['search_title' => mb_substr(ContentText::normal($title), 0, 255), 'search_text' => mb_substr($text, 0, 200000)];
    }

    /** @return list<string> Qidiriladigan so'z o'zaklari */
    public static function words(string $query): array
    {
        $words = array_filter(explode(' ', ContentText::normal(mb_substr($query, 0, self::MAX))), fn (string $w) => mb_strlen($w) > 1 || ctype_digit($w));

        return array_slice(array_values(array_unique(array_map(ContentText::stem(...), $words))), 0, self::WORDS);
    }

    /** Hamma so'z bor yozuvlar: avval sarlavhasida uchragani, keyin yangilari. */
    public static function find(string $query, string $locale, int $perPage = 10): ?LengthAwarePaginator
    {
        $words = self::words($query);
        if (! $words) {
            return null;
        }
        $found = EntryTranslation::live()->with(['entry.translations', 'entry.media', 'entry.author', 'entry.categories.translations', 'entry.parent.translations'])
            ->where('locale', $locale)
            ->where(fn ($q) => $q->where('type', '!=', EntryType::Job->value)->orWhere(fn ($w) => $w->open()));
        foreach ($words as $word) {
            $found->where('search_text', 'like', '%'.$word.'%');
        }
        // Ulanish kodlashi "ci" bo'lmasa ham ishlaydi: ikkala tomon ham kichik harfda
        $rank = implode(' + ', array_fill(0, count($words), 'case when search_title like ? then 1 else 0 end'));

        return $found->orderByRaw("({$rank}) desc", array_map(fn (string $w) => '%'.$w.'%', $words))->latest('published_at')->latest('id')->paginate($perPage);
    }

    /** Topilgan so'z atrofidagi matn, so'zning o'zi <mark> ichida. */
    public static function snippet(EntryTranslation $t, string $query, int $length = 220): HtmlString
    {
        $pattern = self::pattern($query);
        $plain = trim($t->excerpt.' '.ContentText::of($t->blocks)->plain());
        if ($pattern && preg_match($pattern, $plain, $m, PREG_OFFSET_CAPTURE)) {
            $before = mb_strlen(substr($plain, 0, $m[0][1]));
            $from = $before > 80 ? $before - 60 : 0;
            if ($from > 0 && ($space = mb_strpos($plain, ' ', $from)) !== false && $space < $before) {
                $from = $space + 1;
            }
            $plain = ($from > 0 ? '…' : '').mb_substr($plain, $from);
        }

        return self::mark(Str::limit($plain, $length, '…', true), $query);
    }

    public static function mark(string $text, string $query): HtmlString
    {
        $pattern = self::pattern($query);
        $parts = $pattern ? preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE) : [$text];

        return new HtmlString(implode('', array_map(fn (string $part, int $i) => $i % 2 ? '<mark>'.e($part).'</mark>' : e($part), $parts, array_keys($parts))));
    }

    private static function pattern(string $query): ?string
    {
        $words = array_map(fn (string $w) => implode("['’‘ʻʼ`]?", array_map(fn ($c) => preg_quote($c, '/'), mb_str_split($w))), self::words($query));

        return $words ? '/((?:'.implode('|', $words).')[\p{L}\p{N}\'’‘ʻʼ`]*)/iu' : null;
    }

    /** Til almashtirgich so'rovni ham olib o'tadi. @return array<string, string> */
    public static function links(string $query): array
    {
        $links = [];
        foreach (Languages::codes() as $code) {
            if ($url = self::url($code)) {
                $links[$code] = $url.($query !== '' ? '?q='.rawurlencode($query) : '');
            }
        }

        return $links;
    }
}
