<?php

namespace App\Filament\Resources\Forms\Pages;

use App\Filament\Resources\Forms\FormResource;
use App\Models\Form;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageForms extends ManageRecords
{
    protected static string $resource = FormResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->modalWidth('md')->using(fn (array $data) => FormResource::build($data))
                ->successRedirectUrl(fn (Form $record) => FormResource::getUrl('edit', ['record' => $record])),
        ];
    }
}
