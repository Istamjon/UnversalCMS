<?php

namespace App\Policies;

class AuditLogPolicy extends AbilityPolicy
{
    protected string $ability = 'settings.manage';
}
