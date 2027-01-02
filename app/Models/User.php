<?php

namespace App\Models;

use App\Cms\Access\Roles;
use App\Cms\Panel\Preferences;
use App\Enums\EntryType;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\ValidationException;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'locales', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected static function booted(): void
    {
        static::updating(fn (self $user) => $user->keepLastSuperAdmin($user->isSuperAdmin()));
        static::deleting(fn (self $user) => $user->keepLastSuperAdmin(false));
        static::saved(function (self $user) {
            $changed = array_diff(array_keys($user->getChanges()), ['updated_at', 'remember_token']);
            if (auth()->check() && ($user->wasRecentlyCreated || $changed)) {
                AuditLog::record($user->wasRecentlyCreated ? 'user.created' : 'user.updated', $user->email.($changed ? ': '.implode(', ', $changed) : ''));
            }
        });
        static::deleted(function (self $user) {
            AuditLog::record('user.deleted', $user->email);
            Preferences::forget($user->id);
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'locales' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }

    /** @return list<string> */
    public function abilities(): array
    {
        return $this->is_active ? Roles::find($this->role)['abilities'] ?? [] : [];
    }

    /** Kontent ruxsati turga bog'liq: tur berilmasa, birorta turda bo'lsa yetadi. */
    public function allows(string $ability, ?EntryType $type = null): bool
    {
        $mine = $this->abilities();
        if (! in_array($ability, Roles::TYPED, true)) {
            return in_array($ability, $mine, true);
        }

        return array_intersect(array_map(fn (EntryType $t) => $ability.':'.$t->value, $type ? array_filter([$type], fn (EntryType $t) => $t->enabled()) : EntryType::active()), $mine) !== [];
    }

    public function isSuperAdmin(): bool
    {
        return $this->is_active && $this->role === Role::SuperAdmin->value;
    }

    public function roleLabel(): string
    {
        return Roles::label($this->role);
    }

    /** Til rolda ham, foydalanuvchining o'zida ham ochiq bo'lishi kerak. Bo'sh ro'yxat cheklov yo'q degani. */
    public function canUseLocale(string $locale): bool
    {
        return in_array($locale, Roles::localesOf($this->role, $this->locales ?? []), true);
    }

    /** Panel boshqaruvchisiz qolmasin. */
    private function keepLastSuperAdmin(bool $remains): void
    {
        $was = $this->getOriginal('role') === Role::SuperAdmin->value && $this->getOriginal('is_active');
        if ($was && ! $remains && ! static::whereKeyNot($this->getKey())->where('role', Role::SuperAdmin->value)->where('is_active', true)->lockForUpdate()->exists()) {
            throw ValidationException::withMessages(['role' => __('Oxirgi bosh administratorni olib tashlab bo\'lmaydi.')]);
        }
    }
}
