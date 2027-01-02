<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    const UPDATED_AT = null;

    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Paneldan qo'shilgan, o'zgargan va o'chirilgan yozuvlar jurnalga o'zi tushadi. @param class-string<Model> $model */
    public static function watch(string $model, string $name, string $label, bool $updates = true): void
    {
        foreach (['created', 'deleted', ...($updates ? ['updated'] : [])] as $event) {
            // Hech narsa qaytarmaydi: false qaytsa, Laravel shu hodisaning qolgan tinglovchilarini (kesh tozalash) ishlatmaydi
            $model::$event(function (Model $record) use ($name, $event, $label): void {
                if (auth()->check() && ! $record->getAttribute('is_auto')) {
                    static::record($name.'.'.$event, (string) $record->getAttribute($label));
                }
            });
        }
    }

    public static function record(string $action, ?string $subject = null): void
    {
        static::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject' => $subject === null ? null : mb_substr($subject, 0, 250),
            'ip' => request()->ip(),
        ]);
    }
}
