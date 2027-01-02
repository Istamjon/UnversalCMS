<?php

namespace App\Models;

use App\Cms\Forms\FormFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormSubmission extends Model
{
    protected $guarded = [];

    /** data: javoblar o'sha paytdagi nomlari bilan. Forma keyin o'zgarsa ham, eski ariza o'qiladi. */
    protected $casts = ['data' => 'array', 'telegram' => 'array', 'telegram_next_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleted(fn (self $s) => FormFiles::forget($s));
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    /** Ism, aloqa va xabardan boshqa javoblar. @return list<array{label: string, value: string, files?: list<array{name: string, size: int, path: string}>}> */
    public function extra(): array
    {
        return array_values(array_filter($this->data ?? [], fn (array $d) => empty($d['main'])));
    }
}
