<?php

namespace App\Models;

use App\Cms\Seo\RedirectService;
use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'is_auto' => 'boolean'];

    protected static function booted(): void
    {
        AuditLog::watch(self::class, 'redirect', 'from_path');
        static::saving(function (self $redirect) {
            $redirect->from_path = RedirectService::normalize($redirect->from_path);
            $redirect->from_hash = sha1($redirect->from_path);
        });
        static::saved(fn () => RedirectService::flush());
        static::deleted(fn () => RedirectService::flush());
    }
}
