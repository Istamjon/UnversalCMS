<?php

namespace App\Policies;

class LanguagePolicy extends AbilityPolicy
{
    protected string $ability = 'settings.manage';
}
