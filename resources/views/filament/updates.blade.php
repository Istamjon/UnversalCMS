<x-filament-panels::page>
    <x-filament::section>
        <p>O'rnatilgan versiya: <strong>{{ config('cms.version') }}</strong></p>
        @if ($backup)
            <div wire:poll.1s="step"><p>Bazadan zaxira olinmoqda, sahifani yopmang: {{ $percent }}%</p><progress class="cms-progress" max="100" value="{{ $percent }}"></progress></div>
        @elseif ($zip)
            <p>{{ $version }} versiya tayyor, imzosi to'g'ri. Avval bazadan nusxa olinadi, keyin sayt bir necha daqiqa "yangilanmoqda" sahifasini ko'rsatadi. Xato chiqsa, eski versiya o'zi qaytadi. Bu paytda hech kim kontent kiritmasin.</p>
            <x-filament::button wire:click="begin" style="margin-top:1rem">{{ $version }} versiyaga yangilash</x-filament::button>
        @else
            <p>Yangilash paketi bitta ZIP fayl. Faqat loyiha kaliti bilan imzolangan paket qabul qilinadi. Yuklangan fayllar, temalar va sozlamalarga tegilmaydi.</p>
        @endif
    </x-filament::section>
    @if ($history)
        <x-filament::section heading="Oldingi yangilashlar"><pre class="cms-log">{{ implode("\n", $history) }}</pre></x-filament::section>
    @endif
</x-filament-panels::page>
