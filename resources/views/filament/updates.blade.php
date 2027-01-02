<x-filament-panels::page>
    <x-filament::section>
        <p>Joriy versiya: <strong>{{ config('cms.version') }}</strong></p>
        @if ($backup)
            <div wire:poll.1s="step"><p>Zaxira olinmoqda: {{ $percent }}%. Sahifani yopmang.</p><progress class="cms-progress" aria-label="Zaxira jarayoni" max="100" value="{{ $percent }}"></progress></div>
        @elseif ($zip)
            <p class="cms-note">{{ $version }} paketi tekshirildi, imzosi to'g'ri.</p>
            <ul class="cms-list"><li>Avval bazadan zaxira olinadi.</li><li>Sayt bir necha daqiqa yopiq turadi, kontent kiritmang.</li><li>Xato chiqsa, eski versiya qaytadi.</li></ul>
            <x-filament::button wire:click="begin" style="margin-top:1rem">{{ $version }} versiyaga yangilash</x-filament::button>
        @else
            <p class="cms-note">Imzolangan ZIP paket kerak. Fayllar, temalar va sozlamalar saqlanadi.</p>
        @endif
    </x-filament::section>
    @if ($history)
        <x-filament::section heading="Tarix"><pre class="cms-log">{{ implode("\n", $history) }}</pre></x-filament::section>
    @endif
</x-filament-panels::page>
