<?php

namespace App\Cms\Media;

use App\Cms\Content\Fields;
use App\Cms\Settings;
use App\Cms\Theme\ThemeManager;
use App\Cms\Theme\Widgets;
use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\Media;
use Illuminate\Support\Str;

/** Fayl qayerlarda ishlatilganini topadi: o'chirishdan oldin ogohlantirish uchun. */
class MediaUsage
{
    /** Ishlatilgan yozuvlar soni. */
    public static function entries(Media $media): int
    {
        $file = basename($media->path);
        $ids = Entry::withTrashed()->where('media_id', $media->id)->pluck('id')->all();
        array_push($ids, ...Fields::entriesWithMedia($media->id));

        // LIKE faqat nomzodlarni saralaydi, aniq tekshiruv quyida.
        EntryTranslation::query()->select(['id', 'entry_id', 'blocks', 'seo'])
            ->where(fn ($q) => $q->where('blocks', 'like', '%"media_id%')->orWhere('blocks', 'like', '%'.$file.'%')->orWhere('seo', 'like', '%"og_media_id"%'))
            ->chunkById(200, function ($rows) use (&$ids, $media, $file) {
                foreach ($rows as $row) {
                    if ((int) ($row->seo['og_media_id'] ?? 0) === $media->id || self::has($row->blocks, $media->id, $file)) {
                        $ids[] = $row->entry_id;
                    }
                }
            });

        return count(array_unique($ids));
    }

    /** Logotip, favicon, standart OG rasm yoki tema sozlamasida turibdimi. */
    public static function inSettings(Media $media): bool
    {
        foreach (Settings::all() as $key => $value) {
            $isMedia = in_array($key, ['site.logo_id', 'site.logo_dark_id', 'site.favicon_id', 'seo.default_media_id'], true);
            if (($isMedia && (int) $value === $media->id) || ($key === 'theme.'.app(ThemeManager::class)->active() && self::inTheme((array) $value, $media->id))
                || ($key === Widgets::KEY && self::has($value, $media->id, basename($media->path)))) {
                return true;
            }
        }

        return false;
    }

    public static function isUsed(Media $media): bool
    {
        return self::inSettings($media) || self::entries($media) > 0;
    }

    public static function warning(Media $media): string
    {
        $places = array_filter([($n = self::entries($media)) ? __(':n ta sahifada', ['n' => $n]) : null, self::inSettings($media) ? __('sayt sozlamalarida') : null]);

        return $places ? __(':value ishlatilgan, u yerda ko\'rinmay qoladi. Tiklab bo\'lmaydi.', ['value' => Str::ucfirst(implode(__(' va '), $places))]) : __('Tiklab bo\'lmaydi.');
    }

    private static function has(mixed $node, int $id, string $file): bool
    {
        foreach ((array) $node as $key => $value) {
            $hit = match (true) {
                $key === 'media_id' => (int) $value === $id,
                $key === 'media_ids' => in_array($id, array_map(intval(...), (array) $value), true),
                is_array($value) => self::has($value, $id, $file),
                default => is_string($value) && str_contains($value, $file),
            };
            if ($hit) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $values */
    private static function inTheme(array $values, int $id): bool
    {
        foreach (app(ThemeManager::class)->fields(app(ThemeManager::class)->active()) as $field) {
            if (($field['type'] ?? '') === 'media' && in_array($id, array_map(intval(...), (array) ($values[$field['key'] ?? ''] ?? [])), true)) {
                return true;
            }
        }

        return false;
    }
}
