<?php

namespace App\Policies;

class ApiKeyPolicy extends AbilityPolicy
{
    protected string $ability = 'settings.manage';
}
