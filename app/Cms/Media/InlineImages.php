<?php

namespace App\Cms\Media;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;

/** Matn ichidagi rasmlar ham kichik nusxalardan foydalanadi: telefon katta asl faylni yuklamaydi. */
class InlineImages
{
    public static function enhance(string $html, string $locale): string
    {
        $base = preg_quote(Storage::disk('media')->url(''), '~');
        $pattern = '~<img\b(?![^>]*\bsrcset=)[^>]*\bsrc="'.$base.'([^"?]+)"[^>]*>~i';
        if (! preg_match_all($pattern, $html, $found)) {
            return $html;
        }
        $media = Media::whereIn('path', array_unique($found[1]))->get()->keyBy('path');

        return (string) preg_replace_callback($pattern, function (array $m) use ($media, $locale) {
            $item = $media->get($m[1]);
            $extra = '';
            if ($item && $item->srcset() !== '') {
                $extra .= ' srcset="'.e($item->srcset()).'" sizes="(min-width: 800px) 760px, 100vw"';
            }
            if ($item?->width && ! str_contains($m[0], ' width=')) {
                $extra .= ' width="'.$item->width.'" height="'.$item->height.'"';
            }
            if (! str_contains($m[0], ' alt=')) {
                $extra .= ' alt="'.e($item?->altFor($locale) ?? '').'"';
            }

            return preg_replace('~\s*/?>$~', $extra.'>', $m[0]);
        }, $html);
    }
}
