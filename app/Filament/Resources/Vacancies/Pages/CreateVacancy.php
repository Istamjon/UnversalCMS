<?php

namespace App\Filament\Resources\Vacancies\Pages;

use App\Filament\Support\CreateEntry;
use App\Filament\Resources\Vacancies\VacancyResource;

class CreateVacancy extends CreateEntry
{
    protected static string $resource = VacancyResource::class;
}
