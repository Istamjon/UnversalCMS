<?php

namespace App\Policies;

class FormSubmissionPolicy extends AbilityPolicy
{
    protected string $ability = 'submissions.manage';
}
