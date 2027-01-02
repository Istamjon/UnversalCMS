<?php

namespace App\Policies;

class CategoryPolicy extends AbilityPolicy
{
    protected string $ability = 'structure.manage';
}
