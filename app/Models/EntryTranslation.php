<?php

namespace App\Models;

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
        'published_at' => 'datetime',
    ];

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
            ->whereHas('entry', fn ($q) => $q->whereNull('deleted_at'));
    }

    public function isLive(): bool
    {
        return $this->status === Status::Published
            && $this->published_at?->lte(now())
            && ! $this->entry?->trashed();
    }

    public function isScheduled(): bool
    {
        return $this->status === Status::Published && $this->published_at?->isFuture();
    }
}
