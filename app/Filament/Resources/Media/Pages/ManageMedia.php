<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use App\Filament\Support\MediaSelect;
use App\Models\Media;
use App\Models\MediaFolder;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cookie;
use Livewire\Attributes\Locked;

class ManageMedia extends ManageRecords
{
    protected static string $resource = MediaResource::class;

    /** grid yoki list. Tanlov shu brauzerda bir yil eslab qolinadi. */
    #[Locked]
    public string $mode = 'grid';

    public function mount(): void
    {
        $this->mode = request()->cookie('cms_media_view') === 'list' ? 'list' : 'grid';
        parent::mount();
    }

    private function modeAction(string $mode, string $label, Heroicon $icon): Action
    {
        return Action::make($mode)->label($label)->hiddenLabel()->tooltip($label)->icon($icon)->color(fn () => $this->mode === $mode ? 'primary' : 'gray')
            ->extraAttributes(fn () => ['aria-pressed' => $this->mode === $mode ? 'true' : 'false'])
            ->action(function () use ($mode) {
                $this->mode = $mode;
                Cookie::queue('cms_media_view', $mode, 60 * 24 * 365);
                $this->table = $this->table($this->makeTable());
                $this->flushCachedTableRecords();
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                $this->modeAction('grid', __('Katak ko\'rinishi'), Heroicon::OutlinedSquares2x2),
                $this->modeAction('list', __('Ro\'yxat ko\'rinishi'), Heroicon::OutlinedListBullet),
            ])->buttonGroup(),
            Action::make('folders')->label(__('Papkalar'))->color('gray')->icon(Heroicon::OutlinedFolder)->visible(fn () => auth()->user()->allows('media.manage'))
                ->fillForm(fn () => ['folders' => MediaFolder::orderBy('name')->get(['id', 'name'])->toArray()])
                ->schema([Repeater::make('folders')->hiddenLabel()->reorderable(false)->addActionLabel(__('Papka qo\'shish'))->addActionAlignment('start')->defaultItems(0)->compact()->table([TableColumn::make(__('Nomi'))])->schema([Hidden::make('id'), TextInput::make('name')->label(__('Nomi'))->required()->maxLength(120)])])
                ->modalDescription(__('Papka o\'chsa, fayllari papkasiz qoladi.'))->modalSubmitActionLabel(__('Saqlash'))->modalWidth('2xl')
                ->action(function (array $data) {
                    $rows = collect($data['folders']);
                    MediaFolder::whereNotIn('id', $rows->pluck('id')->filter())->get()->each->delete();
                    $rows->each(fn ($r) => ! empty($r['id']) ? MediaFolder::whereKey($r['id'])->update(['name' => $r['name']]) : MediaFolder::create(['name' => $r['name']]));
                    Notification::make()->success()->title(__('Saqlandi'))->send();
                }),
            Action::make('upload')->label(__('Fayl yuklash'))->icon(Heroicon::OutlinedArrowUpTray)->visible(fn () => auth()->user()->can('create', Media::class))
                ->modalSubmitActionLabel(__('Yuklash'))
                ->schema(MediaSelect::uploadForm())->modalWidth('lg')
                ->action(fn (array $data) => MediaSelect::saveAll($data)),
        ];
    }
}
