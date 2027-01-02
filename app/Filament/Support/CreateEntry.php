<?php

namespace App\Filament\Support;

use App\Cms\Languages;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

abstract class CreateEntry extends CreateRecord
{
    use SavesEntry;

    protected static bool $canCreateAnother = false;

    #[Locked]
    public string $lang = '';

    public function mount(): void
    {
        $allowed = array_values(array_filter(Languages::codes(), fn ($c) => auth()->user()->canUseLocale($c)));
        abort_unless((bool) $allowed, 403, 'Sizga birorta ham til ochilmagan.');
        $this->lang = in_array(request()->query('lang'), $allowed, true) ? request()->query('lang') : (in_array(Languages::default(), $allowed, true) ? Languages::default() : $allowed[0]);
        parent::mount();
    }

    /** Sarlavha qatoridagi tugmalar. @return list<Action|ActionGroup> */
    public function editorActions(): array
    {
        return [
            ActionGroup::make([
                $this->getCreateFormAction()->label('Saqlash'),
                ActionGroup::make([
                    Action::make('publish')->label('Saqlash va nashr qilish')->icon(Heroicon::OutlinedGlobeAlt)
                        ->visible(fn () => auth()->user()->allows('content.publish'))->action(fn () => $this->withStatus('published', fn () => $this->create())),
                    Action::make('review')->label('Saqlash va tekshiruvga yuborish')->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->action(fn () => $this->withStatus('review', fn () => $this->create())),
                ])->label('Saqlashning boshqa usullari')->icon(Heroicon::ChevronDown)->color('primary')->button()->hiddenLabel()->dropdownPlacement('bottom-end')->dropdownWidth('sm'),
            ])->buttonGroup(),
        ];
    }

    protected function handleRecordCreation(array $data): Model
    {
        return $this->persist(null, $this->lang, $data)->entry;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->record, 'lang' => $this->lang]);
    }
}
