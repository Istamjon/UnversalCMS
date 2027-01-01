<?php

namespace App\Filament\Support;

use App\Cms\Languages;
use Filament\Resources\Pages\CreateRecord;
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

    public function getSubheading(): string
    {
        return 'Til: '.(Languages::options()[$this->lang] ?? $this->lang).'. Boshqa tillar saqlangandan keyin qo\'shiladi.';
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
