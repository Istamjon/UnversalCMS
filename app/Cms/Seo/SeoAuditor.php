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
            $add('warning', "Title juda qisqa: {$length} belgi. 30-60 belgi tavsiya qilinadi.");
        } elseif ($length > 65) {
            $add('warning', "Title uzun: {$length} belgi. Qidiruvda 60 belgidan keyingisi kesilishi mumkin.");
        }

        $length = mb_strlen($seo['description']);
        if ($length === 0) {
            $add('error', 'Meta description yo\'q, uni matndan ham olib bo\'lmadi.');
        } elseif ($length < 70) {
            $add('warning', "Meta description qisqa: {$length} belgi. 120-160 belgi tavsiya qilinadi.");
        } elseif ($length > 165) {
            $add('warning', "Meta description uzun: {$length} belgi.");
        }

        if (empty($t->blocks)) {
            $add('error', 'Sahifada birorta ham kontent bloki yo\'q.');
        }
        if (str_contains($seo['robots'], 'noindex')) {
            $add('warning', 'Sahifa qidiruvdan yopilgan (noindex).');
        }
        if (! $seo['image']) {
            $add('info', 'Ijtimoiy tarmoqlar uchun rasm tanlanmagan.');
        }

        $images = Blocks::media($t->blocks ?? []);
        if ($t->entry->media) {
            $images->put($t->entry->media->id, $t->entry->media);
        }
        foreach ($images as $media) {
            if ($media->isImage() && $media->altFor($t->locale) === '') {
                $add('error', "Rasmda {$t->locale} tilida alt matn yo'q: {$media->name}");
            }
        }

        $same = EntryTranslation::live()->where('locale', $t->locale)->whereKeyNot($t->id)->where('title', $t->title)->first();
        if ($same) {
            $add('warning', 'Xuddi shu sarlavhali boshqa sahifa bor.');
        }

        $live = $t->entry->translations()->live()->pluck('locale')->all();
        foreach (Languages::options() as $code => $name) {
            if ($code !== $t->locale && ! in_array($code, $live, true)) {
                $add('info', "{$name} tilida nashr qilinmagan, shuning uchun hreflang va sitemap'ga kirmaydi.");
            }
        }

        return $issues;
    }
}
