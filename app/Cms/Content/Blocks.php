<?php

namespace App\Cms\Content;

use App\Cms\Forms\FormPresenter;
use App\Cms\Theme\LazyLoad;
use App\Enums\EntryType;
use App\Models\EntryTranslation;
use App\Models\Form;
use App\Models\Media;
use Illuminate\Support\Collection;

class Blocks
{
    /** Bitta so'rovda ishlatiladigan barcha rasmlarni oldindan yuklaydi. @return Collection<int, Media> */
    public static function media(array $blocks): Collection
    {
        $ids = [];
        array_walk_recursive($blocks, function ($value, $key) use (&$ids) {
            if ($value && is_numeric($value) && ($key === 'media_id' || is_int($key))) {
                $ids[] = (int) $value;
            }
        });

        return $ids ? Media::whereIn('id', array_unique($ids))->get()->keyBy('id') : collect();
    }

    /** "entries" bloki uchun oxirgi yozuvlar. @return Collection<int, EntryTranslation> */
    public static function latest(string $type, string $locale, int $limit = 3, ?int $categoryId = null): Collection
    {
        $type = EntryType::archived($type);

        return EntryTranslation::live()->with(['entry.media', 'entry.categories.translations', 'entry.author'])
            ->where(['type' => $type->value, 'locale' => $locale])
            ->when($type === EntryType::Job, fn ($q) => $q->open())
            ->when($categoryId, fn ($q) => $q->whereHas('entry.categories', fn ($c) => $c->whereKey($categoryId)))
            ->latest('published_at')->latest('id')->limit(min(max($limit, 1), 24))->get();
    }

    /** API uchun: media id o'rniga tayyor manzillar, "entries" blokiga ro'yxat. */
    public static function toApi(array $blocks, string $locale): array
    {
        $media = static::media($blocks);

        return array_map(function (array $block) use ($media, $locale) {
            $data = static::expand($block['data'] ?? [], $media, $locale);
            if (($block['type'] ?? '') === 'entries') {
                $data['items'] = static::latest($data['type'] ?? 'post', $locale, (int) ($data['limit'] ?? 3))
                    ->map(fn (EntryTranslation $t) => EntryPresenter::summary($t))->all();
            }
            if (($block['type'] ?? '') === 'contact_form' && ($form = Form::pick($data['form_id'] ?? null))) {
                $data['form'] = FormPresenter::toApi($form, $locale);
            }

            return ['type' => $block['type'] ?? '', 'data' => $data];
        }, array_values($blocks));
    }

    private static function expand(array $data, Collection $media, string $locale): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if ($key === 'media_id') {
                $out['media'] = $value ? $media->get((int) $value)?->toApi($locale) : null;
            } elseif ($key === 'media_ids') {
                $out['media'] = collect($value)->map(fn ($id) => $media->get((int) $id)?->toApi($locale))->filter()->values()->all();
            } elseif ($key === 'html') {
                $out[$key] = LazyLoad::content((string) $value);
            } else {
                $out[$key] = is_array($value) ? static::expand($value, $media, $locale) : $value;
            }
        }

        return $out;
    }
}
