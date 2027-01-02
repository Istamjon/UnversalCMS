<?php

namespace App\Filament\Resources\CaseStudies\Pages;

use App\Filament\Resources\CaseStudies\CaseStudyResource;
use App\Filament\Support\ListEntries;

class ListCaseStudies extends ListEntries
{
    protected static string $resource = CaseStudyResource::class;
}
