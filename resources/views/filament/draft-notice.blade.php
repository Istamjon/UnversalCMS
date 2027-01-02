<div class="cms-draft" role="status">
    <p><b>{{ __('Saqlanmagan matn bor.') }}</b> {{ __(':value da zaxira nusxa olingan.', ['value' => $this->draftAt]) }}</p>
    <div>
        <x-filament::button size="sm" wire:click="restoreDraft">{{ __('Tiklash') }}</x-filament::button>
        <x-filament::button size="sm" color="gray" wire:click="dropDraft">{{ __('O\'chirish') }}</x-filament::button>
    </div>
</div>
