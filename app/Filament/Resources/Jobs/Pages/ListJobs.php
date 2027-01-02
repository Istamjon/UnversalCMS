<?php

namespace App\Filament\Resources\Jobs\Pages;

use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Support\ListEntries;

class ListJobs extends ListEntries
{
    protected static string $resource = JobResource::class;
}
