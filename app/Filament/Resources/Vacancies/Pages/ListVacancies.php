<?php

namespace App\Filament\Resources\Vacancies\Pages;

use App\Filament\Resources\Vacancies\VacancyResource;
use App\Filament\Support\ListEntries;

class ListVacancies extends ListEntries
{
    protected static string $resource = VacancyResource::class;
}
