<?php

namespace App\Cms\Seo;

use App\Cms\Content\ContentText;
use App\Enums\EntryType;

/** Yozuvning 100 balli SEO bahosi. Saqlanmagan formadan ham hisoblanadi, bazaga bog'liq tekshiruvlar SeoAuditor'da. */
class SeoHealth
{
    /**
     * @param  array<string, mixed>  $data  title, excerpt, blocks, seo, media_id
     * @return array{score: int, items: list<array{ok: bool, text: string}>}
     */
    public function check(array $data, EntryType $type, string $locale, bool $isHome = false): array
    {
        $seo = (array) ($data['seo'] ?? []);
        $content = ContentText::of((array) ($data['blocks'] ?? []));
        $heading = trim((string) ($data['title'] ?? ''));
        $title = trim((string) ($seo['title'] ?? '')) ?: ($heading === '' ? '' : app(SeoResolver::class)->template($type->value, $heading, $locale, $isHome));
        $description = trim((string) ($seo['description'] ?? '')) ?: (trim((string) ($data['excerpt'] ?? '')) ?: $content->summary(157));
        $keyword = trim((string) (array_values((array) ($seo['keywords'] ?? []))[0] ?? ''));
        $words = $content->words();
        $noAlt = $content->imagesWithoutAlt($locale);

        $score = 0;
        $items = [];
        $add = function (int $points, bool|float $share, string $good, string $bad) use (&$score, &$items) {
            $score += $points * (float) $share;
            $items[] = ['ok' => (float) $share >= 1, 'text' => (float) $share >= 1 ? $good : $bad];
        };
        $range = fn (int $n, int $from, int $to, int $min, int $max) => $n >= $from && $n <= $to ? 1.0 : ($n >= $min && $n <= $max ? 0.5 : 0.0);

        $n = mb_strlen($title);
        $add(15, $range($n, 30, 65, 15, 80), __('Title uzunligi yaxshi'), $n ? __('Title :n belgi, 30-65 bo\'lsin', ['n' => $n]) : __('Sarlavha yo\'q'));
        $n = mb_strlen($description);
        $add(15, $range($n, 120, 165, 60, 200), __('Meta description uzunligi yaxshi'), $n ? __('Meta description :n belgi, 120-160 bo\'lsin', ['n' => $n]) : __('Meta description yo\'q'));
        $add(15, $words >= 300 ? 1.0 : ($words >= 120 ? 0.5 : 0.0), __('Matn yetarli: :words so\'z', ['words' => $words]), $words ? __('Matn qisqa: :words so\'z, kamida 300 bo\'lsin', ['words' => $words]) : __('Matn yo\'q'));
        $add(5, $keyword !== '', __('Kalit so\'z bor'), __('Kalit so\'z yo\'q'));
        $add(10, $keyword !== '' && ContentText::contains($title, $keyword), __('Kalit so\'z title ichida'), __('Title ichida kalit so\'z yo\'q'));
        $add(10, $keyword !== '' && ContentText::contains($description, $keyword), __('Kalit so\'z meta description ichida'), __('Meta description ichida kalit so\'z yo\'q'));
        $add(10, $keyword !== '' && ContentText::contains($content->plain(), $keyword), __('Kalit so\'z matnda'), __('Matnda kalit so\'z yo\'q'));
        $add(5, $content->headings() > 0, __('Ichki sarlavhalar bor'), __('Ichki sarlavha (H2, H3) yo\'q'));
        $add(5, ! empty($data['media_id']) || ! empty($seo['og_media_id']), __('Asosiy rasm bor'), __('Asosiy rasm yo\'q'));
        if ($words || $noAlt) {
            $add(5, $noAlt === 0, __('Rasmlar alt matni joyida'), __(':noalt ta rasmda alt matn yo\'q', ['noalt' => $noAlt]));
        }
        $add(5, $content->links() > 0, __('Havolalar bor'), __('Matnda havola yo\'q'));
        if (str_contains((string) ($seo['robots'] ?? ''), 'noindex')) {
            array_unshift($items, ['ok' => false, 'text' => __('Sahifa qidiruvdan yopilgan (noindex)')]);
        }
        usort($items, fn ($a, $b) => $a['ok'] <=> $b['ok']);

        return ['score' => (int) round($score), 'items' => $items];
    }
}
