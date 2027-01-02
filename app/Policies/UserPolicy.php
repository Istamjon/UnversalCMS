<?php

namespace App\Policies;

use App\Cms\Access\Roles;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->allows('users.manage');
    }

    public function create(User $user): bool
    {
        return $user->allows('users.manage');
    }

    /** O'zidan ko'p huquqli hisobga hech kim tegina olmaydi. */
    public function update(User $user, User $target): bool
    {
        return $user->allows('users.manage') && ($target->is($user) || Roles::canGrant($user, $target->role, $target->locales ?? []));
    }

    public function delete(User $user, User $target): bool
    {
        return $this->update($user, $target) && $target->isNot($user);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
