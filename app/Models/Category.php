<?php

namespace App\Models;

use App\Cms\Languages;
use App\Cms\PageCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn () => PageCache::flush());
        static::deleted(fn () => PageCache::flush());
    }

    public function translations(): HasMany
    {
        return $this->hasMany(CategoryTranslation::class);
    }

    public function entries(): BelongsToMany
    {
        return $this->belongsToMany(Entry::class);
    }

    public function translation(string $locale): ?CategoryTranslation
    {
        return $this->translations->firstWhere('locale', $locale);
    }

    public function label(?string $locale = null): string
    {
        return ($this->translation($locale ?? Languages::default()) ?? $this->translations->first())->name ?? '#'.$this->id;
    }
}
