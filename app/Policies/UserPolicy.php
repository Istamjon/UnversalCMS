<?php

namespace App\Policies;

use App\Enums\Role;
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

    /** Administrator bosh administratorning hisobiga tegina olmaydi. */
    public function update(User $user, User $target): bool
    {
        return $user->allows('users.manage') && ($target->role !== Role::SuperAdmin || $user->role === Role::SuperAdmin);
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
