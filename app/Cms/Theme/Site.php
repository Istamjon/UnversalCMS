<?php

namespace App\Cms\Theme;

use App\Cms\Content\Sanitizer;
use App\Cms\Content\Search;
use App\Cms\Content\Urls;
use App\Cms\Forms\FormPresenter;
use App\Cms\Languages;
use App\Cms\Menus;
use App\Cms\Settings;
use App\Enums\EntryType;
use App\Models\Category;
use App\Models\Entry;
use App\Models\Form;
use App\Models\Media;
use App\Models\Menu;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/** Temaga beriladigan yagona obyekt: $site. Tema bazaga bevosita murojaat qilmaydi. */
class Site
{
    /** @param array<string, string> $links til => shu sahifaning o'sha tildagi yo'li */
    public function __construct(public readonly string $locale, private array $links = []) {}

    public function title(): string
    {
        return Settings::text('site.title', $this->locale, 'CMS');
    }

    public function description(): string
    {
        return Settings::text('site.description', $this->locale);
    }

    public function hreflang(): string
    {
        return Languages::hreflang($this->locale);
    }

    public function home(): string
    {
        return Urls::home($this->locale);
    }

    public function logo(bool $dark = false): ?string
    {
        $id = Settings::get($dark ? 'site.logo_dark_id' : 'site.logo_id') ?: Settings::get('site.logo_id');

        return Media::find($id)?->url();
    }

    public function favicon(): string
    {
        return Media::find(Settings::get('site.favicon_id'))?->url() ?? '/favicon.svg';
    }

    /** @return array{email:string,phone:string,address:string,socials:list<array{name:string,url:string}>} */
    public function contacts(): array
    {
        return [
            'email' => (string) Settings::get('org.email', ''),
            'phone' => (string) Settings::get('org.phone', ''),
            'address' => Settings::text('org.address', $this->locale),
            'socials' => array_values(array_filter(array_map(
                fn ($s) => ['name' => $s['name'] ?? '', 'url' => Sanitizer::url($s['url'] ?? '')], (array) Settings::get('org.socials', [])), fn ($s) => $s['url'] !== '')),
        ];
    }

    /** @return list<array{code:string,name:string,url:string,current:bool}> */
    public function languages(): array
    {
        return Languages::active()->map(fn ($l) => [
            'code' => $l['code'], 'name' => $l['name'], 'flag' => Languages::flag($l['code']),
            'url' => $this->links[$l['code']] ?? Urls::home($l['code']),
            'current' => $l['code'] === $this->locale,
        ])->all();
    }

    public function archiveUrl(string $type): string
    {
        return Urls::archive(EntryType::from($type), $this->locale);
    }

    /** @return list<array{label:string,url:string,new_tab:bool,children:array}> */
    public function menu(string $location): array
    {
        $items = Menu::where('location', $location)->value('items') ?? [];
        $entries = Entry::with('translations')->whereIn('id', Menus::ids($items, 'entry_id'))->get()->keyBy('id');
        $ids = Menus::ids($items, 'category_id');

        return $this->menuItems($items, $entries, $ids ? Category::with('translations')->whereIn('id', $ids)->get()->keyBy('id') : collect());
    }

    private function menuItems(array $items, Collection $entries, Collection $categories): array
    {
        $out = [];
        foreach ($items as $item) {
            $label = trim((string) ($item['label'][$this->locale] ?? ''));
            $children = $this->menuItems($item['children'] ?? [], $entries, $categories);
            $url = '';
            switch ($item['kind'] ?? 'url') {
                case 'entry':
                    if (($t = $entries->get((int) ($item['entry_id'] ?? 0))?->translation($this->locale))?->isLive()) {
                        $url = Urls::path($t);
                        $label = $label ?: $t->title;
                    } else {
                        $label = ''; // shu tilda nashr qilinmagan
                    }
                    break;
                case 'category':
                    $category = $categories->get((int) ($item['category_id'] ?? 0));
                    $url = $category ? (string) Menus::categoryPath($category, $this->locale) : '';
                    $label = $url === '' ? '' : ($label ?: $category->label($this->locale));
                    break;
                case 'archive':
                    $type = EntryType::tryFrom($item['archive'] ?? '') ?? EntryType::Post;
                    $url = Urls::archive($type, $this->locale);
                    $label = $type->enabled() ? ($label ?: __("site.types.{$type->value}", [], $this->locale)) : ''; // bo'lim o'chirilgan
                    break;
                default:
                    $url = Sanitizer::url($item['url'] ?? '');
                    // Tarjimasi yozilmagan havola yo'qolib qolmaydi, asosiy tildagi matni chiqadi
                    $texts = array_filter(array_map(fn ($v) => trim((string) $v), $item['label'] ?? []));
                    $label = $label ?: ($texts[Languages::default()] ?? reset($texts) ?: '');
            }
            if ($label === '') {
                array_push($out, ...$children); // ko'rinmaydigan bandning ichkilari uning o'rniga chiqadi

                continue;
            }
            $out[] = ['label' => $label, 'url' => $url ?: '#', 'new_tab' => (bool) ($item['new_tab'] ?? false), 'children' => $children];
        }

        return $out;
    }

    /** Formalar bo'limida tuzilgan forma. Tanlanmagan bo'lsa, asosiysi. */
    public function form(mixed $id = null, string $page = ''): HtmlString
    {
        $form = Form::pick($id);

        return $form ? FormPresenter::html($form, $this, $page) : new HtmlString;
    }

    /** Panelda shu joyga qo'yilgan vidjetlar. Bo'sh bo'lsa, bo'sh satr. */
    public function widgets(string $area): HtmlString
    {
        return Widgets::html($area, $this);
    }

    /** Qidiruv sahifasi. O'chirilgan bo'lsa, null: tema belgini ko'rsatmaydi. */
    public function searchUrl(): ?string
    {
        return Search::url($this->locale);
    }

    /** Cookie javobini o'zgartirish havolasi: temada <a href="#cookies"> ko'rinishida turadi. Rozilik so'ralmasa, kerak emas. */
    public function asksConsent(): bool
    {
        return Tracking::asksConsent();
    }

    public function option(string $key, mixed $default = null): mixed
    {
        return app(ThemeManager::class)->option($key, $this->locale) ?? $default;
    }

    public function color(string $key, string $default): string
    {
        $value = (string) $this->option($key, $default);

        return preg_match('/^#[0-9a-f]{3,8}$/i', $value) ? $value : $default;
    }

    public function asset(string $file): string
    {
        return app(ThemeManager::class)->asset($file);
    }

    /** Fon rangida o'qiladigan matn rangi. */
    public static function readable(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) < 6) {
            $hex = preg_replace('/(.)/', '$1$1', substr($hex, 0, 3));
        }
        $lum = 0;
        foreach ([0.2126, 0.7152, 0.0722] as $i => $w) {
            $c = hexdec(substr($hex, $i * 2, 2)) / 255;
            $lum += $w * ($c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
        }

        return $lum > 0.36 ? '#0b1a1d' : '#ffffff';
    }
}
