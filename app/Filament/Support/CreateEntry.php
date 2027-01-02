<?php

namespace App\Filament\Support;

use App\Cms\Languages;
use App\Cms\Settings;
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
        abort_unless((bool) $allowed, 403, __('Sizga birorta ham til ochilmagan.'));
        $this->lang = in_array(request()->query('lang'), $allowed, true) ? request()->query('lang') : (in_array(Languages::default(), $allowed, true) ? Languages::default() : $allowed[0]);
        parent::mount();
        $this->findDraft();
    }

    /** Sarlavha qatoridagi tugmalar. @return list<Action|ActionGroup> */
    public function editorActions(): array
    {
        return [
            $this->previewAction()->visible(Settings::get('site.mode') !== 'headless'),
            ActionGroup::make([
                $this->getCreateFormAction()->label(__('Saqlash')),
                ActionGroup::make([
                    Action::make('publish')->label(__('Nashr qilish'))->icon(Heroicon::OutlinedGlobeAlt)
                        ->visible(fn () => auth()->user()->allows('content.publish', static::getResource()::type()))->action(fn () => $this->withStatus('published', fn () => $this->create())),
                    Action::make('review')->label(__('Tekshiruvga yuborish'))->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->action(fn () => $this->withStatus('review', fn () => $this->create())),
                ])->label(__('Saqlash variantlari'))->icon(Heroicon::ChevronDown)->color('primary')->button()->hiddenLabel()->dropdownPlacement('bottom-end')->dropdownWidth('sm'),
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
