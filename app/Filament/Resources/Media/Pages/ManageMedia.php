<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use App\Filament\Support\MediaSelect;
use App\Models\Media;
use App\Models\MediaFolder;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageMedia extends ManageRecords
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('folders')->label('Papkalar')->color('gray')->icon(Heroicon::OutlinedFolder)->visible(fn () => auth()->user()->allows('media.manage'))
                ->fillForm(fn () => ['folders' => MediaFolder::orderBy('name')->get(['id', 'name'])->toArray()])
                ->schema([Repeater::make('folders')->hiddenLabel()->reorderable(false)->addActionLabel('Papka qo\'shish')->addActionAlignment('start')->defaultItems(0)->compact()->table([TableColumn::make('Nomi')])->schema([Hidden::make('id'), TextInput::make('name')->label('Nomi')->required()->maxLength(120)])])
                ->modalDescription('Papka o\'chsa, fayllari papkasiz qoladi.')->modalSubmitActionLabel('Saqlash')->modalWidth('2xl')
                ->action(function (array $data) {
                    $rows = collect($data['folders']);
                    MediaFolder::whereNotIn('id', $rows->pluck('id')->filter())->get()->each->delete();
                    $rows->each(fn ($r) => ! empty($r['id']) ? MediaFolder::whereKey($r['id'])->update(['name' => $r['name']]) : MediaFolder::create(['name' => $r['name']]));
                    Notification::make()->success()->title('Saqlandi')->send();
                }),
            Action::make('upload')->label('Fayl yuklash')->icon(Heroicon::OutlinedArrowUpTray)->visible(fn () => auth()->user()->can('create', Media::class))
                ->modalSubmitActionLabel('Yuklash')
                ->schema(MediaSelect::uploadForm())->modalWidth('lg')
                ->action(fn (array $data) => MediaSelect::saveAll($data)),
        ];
    }
}
