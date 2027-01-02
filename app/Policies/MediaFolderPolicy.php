<?php

namespace App\Policies;

class MediaFolderPolicy extends AbilityPolicy
{
    protected string $ability = 'media.manage';
}
