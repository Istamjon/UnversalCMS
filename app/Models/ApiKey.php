<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    protected $guarded = [];

    protected $hidden = ['hash'];

    protected $casts = ['last_used_at' => 'datetime'];

    protected static function booted(): void
    {
        AuditLog::watch(self::class, 'apikey', 'name', updates: false);
    }

    /** @return array{0: self, 1: string} Kalit matni faqat shu yerda ko'rinadi, bazada xeshi saqlanadi. */
    public static function issue(string $name, int $rateLimit = 120): array
    {
        $plain = 'cms_'.Str::random(40);
        $key = static::create([
            'name' => $name,
            'prefix' => substr($plain, 0, 10),
            'hash' => hash('sha256', $plain),
            'rate_limit' => $rateLimit,
        ]);

        return [$key, $plain];
    }
}
