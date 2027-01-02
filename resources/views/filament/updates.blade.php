<x-filament-panels::page>
    <x-filament::section>
        <p>{{ __('Joriy versiya:') }} <strong>{{ config('cms.version') }}</strong></p>
        @if ($backup)
            <div wire:poll.1s="step"><p>{{ __('Zaxira olinmoqda: :value%. Sahifani yopmang.', ['value' => $percent]) }}</p><progress class="cms-progress" aria-label="{{ __('Zaxira jarayoni') }}" max="100" value="{{ $percent }}"></progress></div>
        @elseif ($zip)
            <p class="cms-note">{{ __(':value paketi tekshirildi, imzosi to\'g\'ri.', ['value' => $version]) }}</p>
            <ul class="cms-list"><li>{{ __('Avval bazadan zaxira olinadi.') }}</li><li>{{ __('Sayt bir necha daqiqa yopiq turadi, kontent kiritmang.') }}</li><li>{{ __('Xato chiqsa, eski versiya qaytadi.') }}</li></ul>
            <x-filament::button wire:click="begin" style="margin-top:1rem">{{ __(':value versiyaga yangilash', ['value' => $version]) }}</x-filament::button>
        @else
            <p class="cms-note">{{ __('Imzolangan ZIP paket kerak. Fayllar, temalar va sozlamalar saqlanadi.') }}</p>
        @endif
    </x-filament::section>
    @if ($history)
        <x-filament::section :heading="__('Tarix')"><pre class="cms-log">{{ implode("\n", $history) }}</pre></x-filament::section>
    @endif
</x-filament-panels::page>
