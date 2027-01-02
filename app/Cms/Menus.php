<?php

namespace App\Cms;

use App\Cms\Content\Sanitizer;
use App\Cms\Content\Urls;
use App\Cms\Theme\ThemeManager;
use App\Enums\EntryType;
use App\Models\Category;
use App\Models\Entry;
use App\Models\Menu;
use Illuminate\Support\Collection;

/**
 * Menyu bandlari: muharrirga tayyorlash, saqlashdan oldin tekshirish va qayerda ishlatilganini topish.
 * Saqlanadigan shakl: kind (entry, archive, category, url), unga mos kalit, label, new_tab, children. Uch daraja.
 */
class Menus
{
    public const DEPTH = 3;

    /** @return array<string, string> Faol tema belgilagan joylar */
    public static function locations(): array
    {
        $themes = app(ThemeManager::class);

        return array_map(fn ($name) => __((string) $name), $themes->manifest($themes->active())['menus'] ?? ['header' => 'Yuqori menyu', 'footer' => 'Pastki menyu']);
    }

    /** Hali menyusi yo'q joylar. @return array<string, string> */
    public static function freeLocations(?Menu $except = null): array
    {
        return array_diff_key(static::locations(), array_flip(Menu::when($except, fn ($q) => $q->whereKeyNot($except->getKey()))->pluck('location')->all()));
    }

    /** O'rnatgich bergan texnik nom o'rniga joyning nomi chiqadi. */
    public static function title(Menu $menu): string
    {
        return $menu->name === $menu->location ? (static::locations()[$menu->location] ?? $menu->name) : $menu->name;
    }

    /** @return list<int> */
    public static function ids(array $items, string $key): array
    {
        $ids = [];
        array_walk_recursive($items, function ($value, $name) use (&$ids, $key) {
            if ($name === $key && $value) {
                $ids[] = (int) $value;
            }
        });

        return array_values(array_unique($ids));
    }

    /** Muharrir uchun: har bandga nomi, turi va qaysi tilda chiqishi qo'shiladi. @return list<array<string, mixed>> */
    public static function describe(array $items): array
    {
        $entries = Entry::withTrashed()->with(['translations', 'parent.translations'])->whereIn('id', static::ids($items, 'entry_id'))->get()->keyBy('id');
        $categories = Category::with('translations')->whereIn('id', static::ids($items, 'category_id'))->get()->keyBy('id');

        return static::describeLevel($items, $entries, $categories);
    }

    private static function describeLevel(array $items, Collection $entries, Collection $categories): array
    {
        return array_values(array_map(function (array $item) use ($entries, $categories) {
            $kind = $item['kind'] ?? 'url';
            $titles = [];
            $live = [];
            $info = match ($kind) {
                'entry' => static::entryInfo($entries->get((int) ($item['entry_id'] ?? 0)), $titles, $live),
                'category' => static::categoryInfo($categories->get((int) ($item['category_id'] ?? 0)), $titles, $live),
                'archive' => static::archiveInfo(EntryType::tryFrom($item['archive'] ?? '') ?? EntryType::Post, $titles, $live),
                default => ['type' => __('Havola'), 'title' => '', 'gone' => false, 'path' => ''],
            };

            return [
                ...array_intersect_key($item, array_flip(['entry_id', 'archive', 'category_id', 'url'])),
                ...($kind === 'archive' ? ['archive' => (EntryType::tryFrom($item['archive'] ?? '') ?? EntryType::Post)->value] : []),
                'kind' => $kind,
                'label' => (object) array_filter((array) ($item['label'] ?? []), fn ($v) => trim((string) $v) !== ''),
                'new_tab' => (bool) ($item['new_tab'] ?? false),
                'info' => [...$info, 'titles' => (object) $titles, 'live' => $live],
                'children' => static::describeLevel($item['children'] ?? [], $entries, $categories),
            ];
        }, $items));
    }

    private static function entryInfo(?Entry $entry, array &$titles, array &$live): array
    {
        $gone = ! $entry || $entry->trashed();
        foreach ($entry->translations ?? [] as $t) {
            $titles[$t->locale] = $t->title;
            if (! $gone && $t->isLive()) {
                $live[] = $t->locale;
            }
        }
        $main = $gone ? null : ($entry->translation(Languages::default()) ?? $entry->translations->first());

        return ['type' => ($entry->type ?? EntryType::Page)->label(), 'title' => $entry?->label() ?? __('O\'chirilgan sahifa'), 'gone' => $gone, 'path' => $main ? Urls::path($main->setRelation('entry', $entry)) : ''];
    }

    private static function categoryInfo(?Category $category, array &$titles, array &$live): array
    {
        foreach ($category->translations ?? [] as $t) {
            $titles[$t->locale] = $t->name;
            $live[] = $t->locale;
        }

        return ['type' => __('Kategoriya'), 'title' => $category?->label() ?? __('O\'chirilgan kategoriya'), 'gone' => ! $category, 'path' => $category ? (string) static::categoryPath($category, $live[0] ?? Languages::default()) : ''];
    }

    private static function archiveInfo(EntryType $type, array &$titles, array &$live): array
    {
        $live = $type->enabled() ? Languages::codes() : [];
        foreach (Languages::codes() as $code) {
            $titles[$code] = __("site.types.{$type->value}", [], $code);
        }

        return ['type' => __('Bo\'lim'), 'title' => $titles[Languages::default()], 'gone' => false, 'path' => Urls::archive($type, Languages::default())];
    }

    public static function categoryPath(Category $category, string $locale): ?string
    {
        $slug = $category->translation($locale)?->slug;

        return $slug ? Urls::archive(EntryType::Post, $locale).'?category='.rawurlencode($slug) : null;
    }

    /**
     * Brauzerdan kelgan daraxtni saqlanadigan shaklga keltiradi.
     *
     * @return array{0: list<array<string, mixed>>, 1: array<string, string>} bandlar va xatolar (band id => xabar)
     */
    public static function clean(array $items): array
    {
        $errors = [];

        return [static::cleanLevel($items, 1, $errors), $errors];
    }

    private static function cleanLevel(array $items, int $depth, array &$errors): array
    {
        $out = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $id = is_scalar($item['id'] ?? null) ? (string) $item['id'] : '';
            $kind = $item['kind'] ?? '';
            $label = [];
            foreach (Languages::codes() as $code) {
                $text = is_string($item['label'][$code] ?? null) ? trim($item['label'][$code]) : '';
                if ($text !== '') {
                    $label[$code] = mb_substr($text, 0, 120);
                }
            }
            $target = match ($kind) {
                'entry' => ($n = (int) ($item['entry_id'] ?? 0)) > 0 ? ['entry_id' => $n] : null,
                'category' => ($n = (int) ($item['category_id'] ?? 0)) > 0 ? ['category_id' => $n] : null,
                'archive' => EntryType::tryFrom(is_string($item['archive'] ?? null) ? $item['archive'] : '')?->hasArchive() ? ['archive' => $item['archive']] : null,
                'url' => ['url' => static::url($item['url'] ?? null)],
                default => null,
            };
            if ($target === null) {
                continue;
            }
            if ($kind === 'url' && $target['url'] === null) {
                $errors[$id] = __('Havola noto\'g\'ri. Masalan: /aloqa yoki https://sayt.uz');
            } elseif ($kind === 'url' && ! $label) {
                $errors[$id] = __('Havola matnini yozing.');
            }
            $out[] = [
                'kind' => $kind, ...$target, 'label' => $label, 'new_tab' => (bool) ($item['new_tab'] ?? false),
                'children' => $depth < self::DEPTH ? static::cleanLevel((array) ($item['children'] ?? []), $depth + 1, $errors) : [],
            ];
        }

        return $out;
    }

    /** Odam yozgan havolani to'g'ri manzilga aylantiradi: sayt.uz, pochta@sayt.uz va telefon raqami ham tushuniladi. */
    public static function url(mixed $url): ?string
    {
        $url = is_string($url) ? trim($url) : '';
        if ($url === '' || mb_strlen($url) > 500) {
            return null;
        }
        if (preg_match('/^\+?[0-9][0-9 ()\-]{5,}$/', $url)) {
            return 'tel:'.preg_replace('/[^0-9+]/', '', $url);
        }
        if (preg_match('/\s/', $url)) {
            return null;
        }
        if (filter_var($url, FILTER_VALIDATE_EMAIL)) {
            return 'mailto:'.$url;
        }
        if (preg_match('~^(?:[\p{L}0-9-]+\.)+\p{L}{2,}(?=$|[:/?#])~u', $url, $host) && ! preg_match('/^[^.]+\.(?:html?|php|pdf|docx?|xlsx?|zip|jpe?g|png)$/i', $host[0])) {
            $url = 'https://'.$url;
        }
        if (preg_match('~^https?:~i', $url) && ! preg_match('~^https?://[^/?#\s.]+(?:\.[^/?#\s.]+)*(?:[/?#]|$)~i', $url)) {
            return null;
        }

        return Sanitizer::url($url) ?: null;
    }

    /** Sahifa yoki kategoriya turgan menyularning nomlari. @return list<string> */
    public static function using(Entry|Category $model): array
    {
        $key = $model instanceof Entry ? 'entry_id' : 'category_id';

        return Menu::all()->filter(fn (Menu $menu) => in_array($model->getKey(), static::ids($menu->items ?? [], $key), true))->map(fn (Menu $menu) => static::title($menu))->values()->all();
    }

    /** O'chirish oynasi uchun matn. */
    public static function warning(Entry|Category $model, string $text): string
    {
        $menus = static::using($model);

        return ($menus ? __('Menyuda turibdi (:menus), u yerdan ham yo\'qoladi.', ['menus' => implode(', ', $menus)]).' ' : '').$text;
    }
}
