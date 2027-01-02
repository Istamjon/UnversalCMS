<?php

namespace App\Models;

use App\Cms\Languages;
use App\Cms\Theme\SiteTexts;
use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    protected $guarded = [];

    protected $casts = ['is_default' => 'boolean', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        AuditLog::watch(self::class, 'language', 'name');
        static::saving(function (self $language) {
            if ($language->is_default) {
                $language->is_active = true;
            }
        });
        static::saved(function (self $language) {
            if ($language->is_default) {
                static::whereKeyNot($language->getKey())->where('is_default', true)->update(['is_default' => false]);
            }
            Languages::flush();
        });
        static::deleted(function (self $language) {
            SiteTexts::forget($language->code);
            Languages::flush();
        });
    }
}
