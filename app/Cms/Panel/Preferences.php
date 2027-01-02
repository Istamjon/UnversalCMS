<?php

namespace App\Cms\Panel;

use App\Cms\Settings;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Foydalanuvchining paneldagi tanlovlari: til va o'qilgan bildirishnomalar. Qaysi qurilmadan kirsa ham bir xil. */
class Preferences
{
    public const LOCALES = ['uz' => 'O\'zbekcha', 'ru' => 'Русский', 'en' => 'English'];

    public const COOKIE = 'cms_panel_locale';

    public static function get(User $user, string $key, mixed $default = null): mixed
    {
        return ((array) Settings::get('panel.user.'.$user->id, []))[$key] ?? $default;
    }

    /** @param array<string, mixed> $values */
    public static function put(User $user, array $values): void
    {
        Settings::putQuietly(['panel.user.'.$user->id => [...(array) Settings::get('panel.user.'.$user->id, []), ...$values]]);
    }

    public static function forget(int $id): void
    {
        DB::table('settings')->where('key', 'panel.user.'.$id)->delete();
        Cache::forget('cms.settings');
    }

    /** Kirish sahifasida foydalanuvchi hali noma'lum, shuning uchun brauzerdagi oxirgi tanlov olinadi. */
    public static function locale(?User $user, mixed $cookie = null): string
    {
        foreach ([$user ? static::get($user, 'locale') : null, $cookie, config('cms.panel_locale')] as $locale) {
            if (is_string($locale) && isset(self::LOCALES[$locale])) {
                return $locale;
            }
        }

        return 'uz';
    }
}
