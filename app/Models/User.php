<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'locales', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected static function booted(): void
    {
        static::saved(function (self $user) {
            $changed = array_diff(array_keys($user->getChanges()), ['updated_at', 'remember_token']);
            if (auth()->check() && ($user->wasRecentlyCreated || $changed)) {
                AuditLog::record($user->wasRecentlyCreated ? 'user.created' : 'user.updated', $user->email.($changed ? ': '.implode(', ', $changed) : ''));
            }
        });
        static::deleted(fn (self $user) => AuditLog::record('user.deleted', $user->email));
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'locales' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }

    public function allows(string $ability): bool
    {
        return $this->is_active && in_array($ability, $this->role->abilities(), true);
    }

    /** Bo'sh ro'yxat hamma tilga ruxsat degani. Administratorlar cheklanmaydi. */
    public function canUseLocale(string $locale): bool
    {
        return in_array($this->role, [Role::SuperAdmin, Role::Admin], true)
            || empty($this->locales)
            || in_array($locale, $this->locales, true);
    }
}
