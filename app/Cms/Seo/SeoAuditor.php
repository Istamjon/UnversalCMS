<?php

namespace App\Cms\Seo;

use App\Cms\Content\Blocks;
use App\Cms\Languages;
use App\Models\EntryTranslation;

class SeoAuditor
{
    /** @return list<array{level: 'error'|'warning'|'info', message: string}> */
    public function check(EntryTranslation $t): array
    {
        $issues = [];
        $add = function (string $level, string $message) use (&$issues) {
            $issues[] = compact('level', 'message');
        };
        $seo = app(SeoResolver::class)->entry($t);

        $length = mb_strlen($seo['title']);
        if ($length < 20) {
            $add('warning', "Title qisqa: {$length} belgi, tavsiya 30-60.");
        } elseif ($length > 65) {
            $add('warning', "Title uzun: {$length} belgi, tavsiya 30-60.");
        }

        $length = mb_strlen($seo['description']);
        if ($length === 0) {
            $add('error', 'Meta description yo\'q.');
        } elseif ($length < 70) {
            $add('warning', "Meta description qisqa: {$length} belgi, tavsiya 120-160.");
        } elseif ($length > 165) {
            $add('warning', "Meta description uzun: {$length} belgi, tavsiya 120-160.");
        }

        if (empty($t->blocks)) {
            $add('error', 'Kontent bloki yo\'q.');
        }
        if (str_contains($seo['robots'], 'noindex')) {
            $add('warning', 'Sahifa qidiruvdan yopilgan (noindex).');
        }
        if (! $seo['image']) {
            $add('info', 'OG rasm tanlanmagan.');
        }

        $images = Blocks::media($t->blocks ?? []);
        if ($t->entry->media) {
            $images->put($t->entry->media->id, $t->entry->media);
        }
        foreach ($images as $media) {
            if ($media->isImage() && $media->altFor($t->locale) === '') {
                $add('error', "Alt matn yo'q ({$t->locale}): {$media->name}");
            }
        }

        $same = EntryTranslation::live()->where('locale', $t->locale)->whereKeyNot($t->id)->where('title', $t->title)->first();
        if ($same) {
            $add('warning', 'Shu sarlavhali boshqa sahifa bor.');
        }

        $live = $t->entry->translations()->live()->pluck('locale')->all();
        foreach (Languages::options() as $code => $name) {
            if ($code !== $t->locale && ! in_array($code, $live, true)) {
                $add('info', "{$name}: nashr qilinmagan, hreflang va sitemap'da yo'q.");
            }
        }

        return $issues;
    }
}
