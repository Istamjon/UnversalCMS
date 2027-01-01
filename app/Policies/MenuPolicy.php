<?php

namespace App\Policies;

class MenuPolicy extends AbilityPolicy
{
    protected string $ability = 'structure.manage';
}
