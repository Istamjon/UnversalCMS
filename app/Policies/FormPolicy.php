<?php

namespace App\Policies;

use App\Models\Form;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class FormPolicy extends AbilityPolicy
{
    protected string $ability = 'forms.manage';

    /** Asosiy forma o'chmaydi: forma tanlanmagan bloklar shuni ko'rsatadi. */
    public function delete(User $user, Model $model): bool
    {
        return parent::delete($user, $model) && $model instanceof Form && ! $model->isStandard();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
