<?php

namespace App\Filament\Resources\Menus\Pages;

use App\Cms\Menus;
use App\Filament\Resources\Menus\MenuResource;
use App\Models\AuditLog;
use App\Models\Menu;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMenus extends ManageRecords
{
    protected static string $resource = MenuResource::class;

    protected function getHeaderActions(): array
    {
        // Har joyda bitta menyu bo'ladi: bo'sh joy qolmasa, yaratadigan narsa ham yo'q
        return [
            CreateAction::make()->modalWidth('md')->createAnother(false)->visible(fn () => MenuResource::canCreate() && Menus::freeLocations() !== [])
                ->mutateDataUsing(fn (array $data) => [...$data, 'items' => []])
                ->after(fn (Menu $record) => AuditLog::record('menu.created', $record->name))
                ->successRedirectUrl(fn (Menu $record) => MenuResource::getUrl('edit', ['record' => $record])),
        ];
    }
}
