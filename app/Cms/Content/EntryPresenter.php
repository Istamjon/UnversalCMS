<?php

namespace App\Cms\Content;

use App\Cms\Seo\SeoResolver;
use App\Enums\EntryType;
use App\Models\EntryTranslation;
use Illuminate\Support\Arr;

/** API javoblari. Faqat nashrdagi tarjima beriladi, tekshiruv so'rovning o'zida (live scope). */
class EntryPresenter
{
    /** @return array<string, mixed> */
    public static function summary(EntryTranslation $t): array
    {
        $entry = $t->entry;

        return [
            'id' => $entry->id,
            'type' => $entry->type->value,
            'locale' => $t->locale,
            'title' => $t->title,
            'slug' => $t->slug,
            'path' => Urls::path($t),
            'excerpt' => $t->excerpt,
            'published_at' => $t->published_at?->toIso8601String(),
            'updated_at' => $t->updated_at?->toIso8601String(),
            'author' => $entry->author?->name,
            'image' => $entry->media?->toApi($t->locale),
            'categories' => $entry->categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->translation($t->locale)?->name, 'slug' => $c->translation($t->locale)?->slug])
                ->filter(fn ($c) => $c['name'])->values()->all(),
            'meta' => $entry->meta ?? [],
            'fields' => array_map(fn (array $f) => [...Arr::except($f, 'media'), 'url' => $f['url'] && $f['media'] ? url($f['url']) : $f['url']], Fields::show($t, true)),
            ...($t->type === EntryType::Job ? ['expired' => Fields::expired($t)] : []),
        ];
    }

    /** @return array<string, mixed> */
    public static function full(EntryTranslation $t): array
    {
        return [
            ...static::summary($t),
            'blocks' => Blocks::toApi($t->blocks ?? [], $t->locale),
            'seo' => app(SeoResolver::class)->entry($t),
        ];
    }
}
