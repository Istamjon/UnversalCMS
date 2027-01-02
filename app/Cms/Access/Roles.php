<?php

namespace App\Cms\Access;

use App\Cms\Languages;
use App\Cms\Settings;
use App\Enums\EntryType;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Rollar va ruxsatlar. Asosiy rollar kodda (App\Enums\Role), o'zgartirilgani va yangilari "access.roles" sozlamasida.
 * Kontent ruxsatlari har tur uchun alohida saqlanadi: content.edit:page, content.edit:post.
 */
class Roles
{
    public const KEY = 'access.roles';

    /** Har kontent turi uchun alohida beriladigan ruxsatlar. */
    public const TYPED = ['content.view', 'content.own', 'content.edit', 'seo.edit', 'content.publish', 'content.delete'];

    public const PLAIN = ['media.upload', 'media.manage', 'structure.manage', 'forms.manage', 'submissions.manage', 'seo.manage', 'users.manage', 'settings.manage', 'system.manage'];

    /** Kattasi bor joyda kichigi ham bo'ladi. */
    private const IMPLIES = [
        'content.own' => ['content.view'], 'content.edit' => ['content.view', 'content.own'], 'seo.edit' => ['content.view'],
        'content.publish' => ['content.view'], 'content.delete' => ['content.view'], 'media.manage' => ['media.upload'],
    ];

    /** @return array<string, array{slug: string, name: string, abilities: list<string>, locales: list<string>, builtin: bool, changed: bool}> */
    public static function all(): array
    {
        $saved = (array) Settings::get(static::KEY, []);
        $roles = [];
        foreach (Role::cases() as $role) {
            $own = $role === Role::SuperAdmin ? null : ($saved[$role->value] ?? null);
            $roles[$role->value] = [
                'slug' => $role->value, 'name' => $own['name'] ?? $role->label(), 'abilities' => static::expand($own['abilities'] ?? $role->abilities()),
                'locales' => $own['locales'] ?? [], 'builtin' => true, 'changed' => $own !== null,
            ];
        }
        foreach ($saved as $slug => $own) {
            $roles[$slug] ??= ['slug' => $slug, 'name' => $own['name'], 'abilities' => static::expand($own['abilities']), 'locales' => $own['locales'] ?? [], 'builtin' => false, 'changed' => false];
        }

        return $roles;
    }

    /** @return array{slug: string, name: string, abilities: list<string>, locales: list<string>, builtin: bool, changed: bool}|null */
    public static function find(?string $slug): ?array
    {
        return static::all()[$slug] ?? null;
    }

    public static function label(?string $slug): string
    {
        return static::find($slug)['name'] ?? __('Rol yo\'q');
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_map(fn (array $role) => $role['name'], static::all());
    }

    /**
     * Ruxsatlar ro'yxatini to'liq ko'rinishga keltiradi, noma'lumlari tashlanadi.
     *
     * @param  array<mixed>  $abilities
     * @return list<string>
     */
    public static function expand(array $abilities): array
    {
        $full = [];
        foreach (array_filter($abilities, 'is_string') as $ability) {
            [$name, $type] = [...explode(':', $ability, 2), null];
            foreach ([$name, ...(self::IMPLIES[$name] ?? [])] as $one) {
                if (in_array($one, self::PLAIN, true) && $type === null) {
                    $full[] = $one;
                } elseif (in_array($one, self::TYPED, true)) {
                    foreach ($type === null ? EntryType::cases() : array_filter([EntryType::tryFrom($type)]) as $case) {
                        $full[] = $one.':'.$case->value;
                    }
                }
            }
        }

        return array_values(array_unique($full));
    }

    /** O'zida yo'q huquqni hech kim boshqaga bera olmaydi. @param list<string> $locales Foydalanuvchining o'ziga qo'yilgan cheklov */
    public static function canGrant(User $actor, ?string $slug, array $locales = []): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }
        if (! $actor->allows('users.manage') || $slug === Role::SuperAdmin->value) {
            return false;
        }
        $role = static::find($slug);

        return ! $role || (array_diff($role['abilities'], $actor->abilities()) === [] && static::coversLocales($actor, static::localesOf($slug, $locales)));
    }

    /** Shu rol va cheklov bilan qaysi tillar ochiq. @param array<mixed> $locales @return list<string> */
    public static function localesOf(?string $slug, array $locales): array
    {
        $limit = static::isUnlimited($slug) ? [] : array_filter([static::find($slug)['locales'] ?? [], $locales]);

        return array_values(array_intersect(array_column(Languages::all()->all(), 'code'), ...$limit));
    }

    /** Administrator va bosh administrator til bo'yicha cheklanmaydi. */
    public static function isUnlimited(?string $slug): bool
    {
        return in_array($slug, [Role::SuperAdmin->value, Role::Admin->value], true);
    }

    /** Nega bu rolni o'zgartirib bo'lmasligi. Mumkin bo'lsa null. */
    public static function locked(User $actor, string $slug): ?string
    {
        return match (true) {
            $slug === Role::SuperAdmin->value => __('Bosh administratorda doim hamma ruxsat bor.'),
            $slug === $actor->role => __('O\'z rolingizni o\'zgartira olmaysiz.'),
            ! static::canGrant($actor, $slug) => __('Bu rolda sizda yo\'q ruxsatlar bor.'),
            default => null,
        };
    }

    /**
     * @param  array{name?: mixed, abilities?: mixed, locales?: mixed}  $data
     * @return string rol kodi
     */
    public static function save(User $actor, ?string $slug, array $data): string
    {
        static::authorize($actor, $slug);
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 60) {
            throw ValidationException::withMessages(['data.name' => __('Rol nomini yozing, ko\'pi bilan 60 belgi.')]);
        }
        if (collect(static::all())->contains(fn (array $r) => $r['slug'] !== $slug && mb_strtolower($r['name']) === mb_strtolower($name))) {
            throw ValidationException::withMessages(['data.name' => __('Bunday nomli rol bor.')]);
        }
        $abilities = static::expand((array) ($data['abilities'] ?? []));
        if (! $abilities) {
            throw ValidationException::withMessages(['data.abilities' => __('Kamida bitta ruxsat belgilang.')]);
        }
        $codes = array_column(Languages::all()->all(), 'code');
        $locales = array_values(array_intersect($codes, (array) ($data['locales'] ?? [])));
        if (! $actor->isSuperAdmin() && (array_diff($abilities, $actor->abilities()) || ! static::coversLocales($actor, $locales ?: $codes))) {
            throw new AuthorizationException(__('O\'zingizda yo\'q ruxsat yoki tilni bera olmaysiz.'));
        }

        $new = $slug === null;
        $slug ??= rtrim(substr(Str::slug($name) ?: 'rol', 0, 14), '-').'-'.Str::lower(Str::random(4));
        $entry = compact('name', 'abilities', 'locales');
        static::store(fn (array $roles) => [...$roles, $slug => $entry]);
        AuditLog::record($new ? 'role.created' : 'role.updated', $name);

        return $slug;
    }

    /** Asosiy rol dastlabki ruxsatlariga qaytadi, qo'shilgani o'chadi. */
    public static function remove(User $actor, string $slug): void
    {
        static::authorize($actor, $slug);
        $role = static::find($slug);
        if ($role['builtin'] && ! $actor->isSuperAdmin() && array_diff(static::expand(Role::from($slug)->abilities()), $actor->abilities())) {
            throw new AuthorizationException(__('O\'zingizda yo\'q ruxsat yoki tilni bera olmaysiz.'));
        }
        if (! $role['builtin'] && User::where('role', $slug)->exists()) {
            throw new AuthorizationException(__('Avval bu roldagi foydalanuvchilarga boshqa rol bering.'));
        }
        static::store(fn (array $roles) => Arr::except($roles, $slug));
        AuditLog::record($role['builtin'] ? 'role.reset' : 'role.deleted', $role['name']);
    }

    private static function authorize(User $actor, ?string $slug): void
    {
        if (! $actor->allows('users.manage')) {
            throw new AuthorizationException;
        }
        if ($slug !== null) {
            abort_unless((bool) static::find($slug), 404);
            if ($reason = static::locked($actor, $slug)) {
                throw new AuthorizationException($reason);
            }
        }
    }

    /** Ikki kishi bir vaqtda saqlasa, biri ikkinchisining rolini yo'qotmasin. */
    private static function store(\Closure $change): void
    {
        DB::transaction(function () use ($change) {
            $row = DB::table('settings')->where('key', static::KEY)->lockForUpdate()->value('value');
            Settings::putQuietly([static::KEY => $change((array) json_decode((string) $row, true))]);
        });
        Cache::forget('cms.settings');
    }

    /** @param list<string> $locales */
    private static function coversLocales(User $actor, array $locales): bool
    {
        return array_diff($locales, static::localesOf($actor->role, $actor->locales ?? [])) === [];
    }
}
