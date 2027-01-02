<?php

namespace App\Models;

use App\Cms\Forms\FormSchema;
use App\Cms\PageCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Form extends Model
{
    protected $guarded = [];

    protected $casts = ['steps' => 'array', 'settings' => 'array', 'style' => 'array'];

    protected static function booted(): void
    {
        static::saved(fn () => PageCache::flush());
        static::deleted(fn () => PageCache::flush());
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    /** Forma tanlanmagan yoki o'chirilgan bo'lsa, asosiy forma chiqadi. */
    public static function pick(mixed $id): ?static
    {
        return (is_numeric($id) ? static::find((int) $id) : null) ?? static::firstWhere('key', FormSchema::STANDARD);
    }

    public function isStandard(): bool
    {
        return $this->key === FormSchema::STANDARD;
    }

    /** Hamma bosqichdagi maydonlar, har biriga bosqich raqami qo'shilgan. @return list<array<string, mixed>> */
    public function fields(): array
    {
        $out = [];
        foreach ($this->steps ?? [] as $i => $step) {
            foreach ($step['fields'] ?? [] as $field) {
                $out[] = [...$field, 'step' => $i];
            }
        }

        return $out;
    }
}
