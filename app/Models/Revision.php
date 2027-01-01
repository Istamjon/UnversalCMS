<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Revision extends Model
{
    const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = ['data' => 'array'];

    public function translation(): BelongsTo
    {
        return $this->belongsTo(EntryTranslation::class, 'entry_translation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
