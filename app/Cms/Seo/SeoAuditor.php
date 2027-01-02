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
            $add('warning', __('Title qisqa: :length belgi, tavsiya 30-60.', ['length' => $length]));
        } elseif ($length > 65) {
            $add('warning', __('Title uzun: :length belgi, tavsiya 30-60.', ['length' => $length]));
        }

        $length = mb_strlen($seo['description']);
        if ($length === 0) {
            $add('error', __('Meta description yo\'q.'));
        } elseif ($length < 70) {
            $add('warning', __('Meta description qisqa: :length belgi, tavsiya 120-160.', ['length' => $length]));
        } elseif ($length > 165) {
            $add('warning', __('Meta description uzun: :length belgi, tavsiya 120-160.', ['length' => $length]));
        }

        if (empty($t->blocks)) {
            $add('error', __('Kontent bloki yo\'q.'));
        }
        if (str_contains($seo['robots'], 'noindex')) {
            $add('warning', __('Sahifa qidiruvdan yopilgan (noindex).'));
        }
        if (! $seo['image']) {
            $add('info', __('OG rasm tanlanmagan.'));
        }

        $images = Blocks::media($t->blocks ?? []);
        if ($t->entry->media) {
            $images->put($t->entry->media->id, $t->entry->media);
        }
        foreach ($images as $media) {
            if ($media->isImage() && $media->altFor($t->locale) === '') {
                $add('error', __('Alt matn yo\'q (:locale): :name', ['locale' => $t->locale, 'name' => $media->name]));
            }
        }

        $same = EntryTranslation::live()->where('locale', $t->locale)->whereKeyNot($t->id)->where('title', $t->title)->first();
        if ($same) {
            $add('warning', __('Shu sarlavhali boshqa sahifa bor.'));
        }

        $live = $t->entry->translations()->live()->pluck('locale')->all();
        foreach (Languages::options() as $code => $name) {
            if ($code !== $t->locale && ! in_array($code, $live, true)) {
                $add('info', __(':name: nashr qilinmagan, hreflang va sitemap\'da yo\'q.', ['name' => $name]));
            }
        }

        return $issues;
    }
}
