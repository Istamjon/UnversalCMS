<div class="cms-draft" role="status">
    <p><b>Saqlanmagan matn bor.</b> {{ $this->draftAt }} da zaxira nusxa olingan.</p>
    <div>
        <x-filament::button size="sm" wire:click="restoreDraft">Tiklash</x-filament::button>
        <x-filament::button size="sm" color="gray" wire:click="dropDraft">O'chirish</x-filament::button>
    </div>
</div>
