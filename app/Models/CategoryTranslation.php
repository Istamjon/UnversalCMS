<?php

namespace App\Models;

use App\Enums\EntryType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryTranslation extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Shu tilda nashr qilingan yozuvi bor kategoriyalar. @return Collection<int, self> */
    public static function used(EntryType $type, string $locale): Collection
    {
        return static::where('locale', $locale)
            ->whereIn('category_id', fn ($q) => $q->select('category_entry.category_id')->from('category_entry')
                ->join('entry_translations', 'entry_translations.entry_id', '=', 'category_entry.entry_id')
                ->where(['entry_translations.type' => $type->value, 'entry_translations.locale' => $locale, 'entry_translations.status' => 'published'])
                ->where('entry_translations.published_at', '<=', now())
                ->join('entries', 'entries.id', '=', 'category_entry.entry_id')->whereNull('entries.deleted_at'))
            ->orderBy('name')->get();
    }
}
