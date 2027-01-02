<?php

namespace App\Cms\Theme;

use App\Cms\Content\Blocks;
use App\Cms\Content\Sanitizer;
use App\Cms\Content\Urls;
use App\Cms\Languages;
use App\Cms\Settings;
use App\Enums\EntryType;
use App\Models\CategoryTranslation;
use App\Models\EntryTranslation;
use App\Models\Media;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;

/**
 * Vidjetlar: tema theme.json dagi "widgets" bilan joylarni belgilaydi, panelda ular to'ldiriladi.
 * Saqlanadigan shakl: joy => [[type, data], ...]. Boshqa tema yoqilsa, unda yo'q joyning vidjetlari bazada qoladi.
 */
class Widgets
{
    public const KEY = 'site.widgets';

    public const TYPES = ['text', 'links', 'posts', 'categories', 'contacts', 'image'];

    /** @return array<string, string> Faol temadagi joylar */
    public static function areas(): array
    {
        $themes = app(ThemeManager::class);
        $areas = $themes->manifest($themes->active())['widgets'] ?? [];

        return array_map(fn ($name) => __((string) $name), is_array($areas) ? $areas : []);
    }

    /** @return list<array{type: string, data: array<string, mixed>}> */
    public static function in(string $area): array
    {
        return array_values(array_filter((array) (((array) Settings::get(self::KEY, []))[$area] ?? []), fn ($w) => is_array($w) && in_array($w['type'] ?? null, self::TYPES, true)));
    }

    /** @param array<string, mixed> $areas */
    public static function save(array $areas): void
    {
        $all = (array) Settings::get(self::KEY, []);
        foreach (array_intersect_key($areas, static::areas()) as $area => $widgets) {
            $all[$area] = [];
            foreach (is_array($widgets) ? $widgets : [] as $widget) {
                if (in_array($widget['type'] ?? null, self::TYPES, true)) {
                    $all[$area][] = ['type' => $widget['type'], 'data' => static::clean((array) ($widget['data'] ?? []))];
                }
            }
        }
        Settings::put([self::KEY => $all]);
    }

    private static function clean(array $data): array
    {
        $data = Arr::only($data, ['title', 'html', 'items', 'limit', 'media_id', 'url']);
        if (is_array($data['html'] ?? null)) {
            $data['html'] = array_map(fn ($html) => trim(strip_tags($html = Sanitizer::html((string) $html), '<img>')) === '' ? '' : $html, $data['html']);
        }
        if (isset($data['items'])) {
            $data['items'] = array_values(array_map(fn ($item) => ['label' => (array) ($item['label'] ?? []), 'url' => Sanitizer::url($item['url'] ?? ''), 'new_tab' => (bool) ($item['new_tab'] ?? false)], (array) $data['items']));
        }
        if (isset($data['url'])) {
            $data['url'] = Sanitizer::url($data['url']);
        }

        return $data;
    }

    /**
     * Shu tilda ko'rinadigan vidjetlar, tayyor qiymatlari bilan. Tema ham, API ham shundan oladi. Bo'sh vidjet chiqmaydi.
     *
     * @return list<array<string, mixed>>
     */
    public static function resolve(string $area, Site $site): array
    {
        $out = [];
        foreach (static::in($area) as $widget) {
            if ($ready = static::ready($widget['type'], $widget['data'] ?? [], $site)) {
                $out[] = ['type' => $widget['type'], ...$ready];
            }
        }

        return $out;
    }

    private static function ready(string $type, array $data, Site $site): ?array
    {
        $locale = $site->locale;
        // Tarjimasi yozilmagan matn asosiy tilda chiqadi
        $say = fn (mixed $texts) => trim((string) (is_array($texts) ? (($texts[$locale] ?? '') ?: ($texts[Languages::default()] ?? '')) : ''));
        $title = $say($data['title'] ?? null);
        $some = fn (array $items, string $default = '') => $items ? ['title' => $title ?: $default, 'items' => $items] : null;

        return match ($type) {
            'text' => ($html = $say($data['html'] ?? null)) !== '' ? ['title' => $title, 'html' => $html] : null,
            'links' => $some(array_values(array_filter(array_map(
                fn ($item) => ['label' => $say($item['label'] ?? null), 'url' => Sanitizer::url($item['url'] ?? ''), 'new_tab' => (bool) ($item['new_tab'] ?? false)], (array) ($data['items'] ?? [])),
                fn (array $item) => $item['label'] !== '' && $item['url'] !== ''))),
            'posts' => $some(Blocks::latest('post', $locale, (int) ($data['limit'] ?? 5))->map(fn (EntryTranslation $t) => [
                'title' => $t->title, 'url' => Urls::path($t), 'published_at' => $t->published_at?->toIso8601String(), 'date' => $t->published_at?->inSiteTime()->format('d.m.Y'),
            ])->all(), __('site.types.post', [], $locale)),
            'categories' => $some(CategoryTranslation::used(EntryType::Post, $locale)->map(fn (CategoryTranslation $c) => [
                'label' => $c->name, 'url' => Urls::archive(EntryType::Post, $locale).'?category='.rawurlencode($c->slug),
            ])->all(), __('site.categories', [], $locale)),
            'contacts' => array_filter($contacts = $site->contacts()) ? ['title' => $title ?: __('site.contacts', [], $locale), ...$contacts] : null,
            'image' => ($media = Media::find($data['media_id'] ?? null)) ? ['title' => $title, 'url' => Sanitizer::url($data['url'] ?? ''), 'image' => $media] : null,
            default => null,
        };
    }

    public static function html(string $area, Site $site): HtmlString
    {
        $widgets = static::resolve($area, $site);

        return new HtmlString($widgets ? trim(view('theme::partials.widgets', ['widgets' => $widgets, 'site' => $site])->render()) : '');
    }

    /** @return array<string, list<array<string, mixed>>> */
    public static function toApi(Site $site): array
    {
        return array_map(fn (array $widgets) => array_map(fn (array $w) => isset($w['image']) ? [...$w, 'image' => $w['image']->toApi($site->locale)] : $w, $widgets),
            collect(static::areas())->map(fn ($name, $area) => static::resolve((string) $area, $site))->all());
    }
}
