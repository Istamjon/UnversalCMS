<?php

namespace App\Cms\Theme;

use App\Cms\Content\Urls;
use App\Cms\Languages;
use App\Cms\Settings;
use App\Models\Entry;

/**
 * Hisoblagichlar (GTM, GA4, Yandex Metrika) va cookie roziligi. Sahifaga faqat ID va matnlar qo'yiladi,
 * yuklashni public/cms/consent.js bajaradi: rozilik yoqilgan bo'lsa, tashrifchi ruxsat bermaguncha hech narsa yuklanmaydi.
 */
class Tracking
{
    public const IDS = ['gtm' => '/GTM-[A-Z0-9]{4,12}/', 'ga' => '/\bG-[A-Z0-9]{6,14}/', 'metrika' => '/(?<!\d)\d{5,12}(?!\d)/'];

    /** Kod to'liq qo'yilsa ham, undan ID ajratib olinadi. Topilmasa, null. */
    public static function id(string $kind, mixed $value): ?string
    {
        return preg_match(self::IDS[$kind], $kind === 'metrika' ? (string) $value : strtoupper((string) $value), $m) ? $m[0] : null;
    }

    /** @return array<string, string> */
    public static function ids(): array
    {
        return array_filter(array_map(fn (string $kind) => (string) static::id($kind, Settings::get('track.'.$kind)), array_combine($kinds = array_keys(self::IDS), $kinds)));
    }

    public static function asksConsent(): bool
    {
        return (bool) Settings::get('consent.on');
    }

    /** So'raladigan turlar. Bittadan ortiq bo'lsa, tashrifchi har birini alohida tanlaydi. @return list<string> */
    public static function purposes(): array
    {
        $code = implode(' ', array_map(fn (string $key) => (string) Settings::get($key), SiteCode::HTML));
        $marketing = isset(static::ids()['gtm']) || preg_match('/data-consent=["\']?marketing/i', $code);

        return ['statistics', ...($marketing ? ['marketing'] : [])];
    }

    /** Sahifaga ham, API'ga ham shu beriladi. @return array<string, mixed> */
    public static function config(string $locale): array
    {
        $out = [...static::ids(), 'webvisor' => (bool) Settings::get('track.webvisor'), 'consent' => null];
        if (static::asksConsent()) {
            $policy = Entry::with('translations')->find(Settings::get('consent.policy_id'));
            $page = $policy?->translation($locale) ?? $policy?->translation(Languages::default());
            $out['consent'] = [
                'purposes' => static::purposes(),
                'text' => trim((string) (Settings::get('consent.text', [])[$locale] ?? '')) ?: __('site.cookie.text', [], $locale),
                'policy' => $page?->setRelation('entry', $policy)->isLive() ? ['label' => $page->title, 'url' => Urls::path($page)] : null,
                // Ro'yxat o'zgarsa, rozilik qayta so'raladi: eski javob yangi hisoblagichga berilmagan
                'version' => substr(md5(implode(',', [...array_keys(static::ids()), ...static::purposes()])), 0, 6),
            ];
        }

        return $out;
    }

    public static function html(string $locale): string
    {
        if (! static::ids() && ! static::asksConsent()) {
            return '';
        }
        $config = static::config($locale);
        if ($config['consent']) {
            $config['words'] = array_intersect_key((array) __('site.cookie', [], $locale), array_flip(['title', 'accept', 'reject', 'choose', 'save', 'statistics', 'marketing', 'needed', 'settings']));
        }
        $url = fn (string $file) => '/cms/'.$file.'?v='.config('cms.version').'-'.@filemtime(public_path('cms/'.$file));
        $config['css'] = $url('consent.css');

        return '<script id="cms-tracking" type="application/json">'.json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)."</script>\n"
            .'<script src="'.e($url('consent.js')).'" defer></script>'."\n";
    }
}
