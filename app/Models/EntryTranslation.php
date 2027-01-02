<?php

namespace App\Models;

use App\Cms\Content\Search;
use App\Enums\EntryType;
use App\Enums\Status;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EntryTranslation extends Model
{
    protected $guarded = [];

    protected $casts = [
        'type' => EntryType::class,
        'status' => Status::class,
        'blocks' => 'array',
        'seo' => 'array',
        'fields' => 'array',
        'published_at' => 'datetime',
    ];

    protected $hidden = ['search_title', 'search_text'];

    protected static function booted(): void
    {
        static::saving(fn (self $t) => $t->forceFill(Search::index((string) $t->title, $t->excerpt, $t->blocks, $t->fields, $t->seo)));
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class)->withTrashed();
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Revision::class)->latest('id');
    }

    /** Nashr vaqti har so'rovda tekshiriladi, cron kerak emas. */
    public function scopeLive(Builder $query): void
    {
        $query->where('status', Status::Published->value)
            ->where('published_at', '<=', now())
            ->whereIn('type', array_map(fn (EntryType $t) => $t->value, EntryType::active()))
            ->whereHas('entry', fn ($q) => $q->whereNull('deleted_at'));
    }

    /** Muddati o'tmagan vakansiyalar. Muddati yozilmagani doim ochiq. */
    public function scopeOpen(Builder $query): void
    {
        $query->whereHas('entry', fn ($q) => $q->where(fn ($w) => $w->whereNull('meta->deadline')->orWhere('meta->deadline', '>=', now()->inSiteTime()->toDateString())));
    }

    public function isLive(): bool
    {
        return $this->status === Status::Published
            && $this->published_at?->lte(now())
            && $this->type?->enabled()
            && ! $this->entry?->trashed();
    }

    public function isScheduled(): bool
    {
        return $this->status === Status::Published && $this->published_at?->isFuture();
    }
}
