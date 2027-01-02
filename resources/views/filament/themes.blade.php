<div class="cms-themes-head">
    <div class="cms-row"><h1 class="fi-header-heading">{{ __('Temalar') }}</h1>{{ $page->installAction }}</div>
    <div class="cms-themes">
        @foreach ($themes as $slug => $theme)
            <div @class(['cms-theme', 'is-active' => $slug === $active])>
                <div class="cms-theme-shot">@php $shot = collect(['png', 'jpg', 'webp'])->first(fn ($e) => is_file(public_path("themes/{$slug}/screenshot.{$e}"))); @endphp
                    @if ($shot)<img src="/themes/{{ $slug }}/screenshot.{{ $shot }}" alt="">@else<span>{{ $theme['name'] }}</span>@endif</div>
                <div><strong>{{ $theme['name'] }}</strong> <small>{{ $theme['version'] }}</small><p>{{ __($theme['description'] ?? '') }}</p></div>
                <div class="cms-row">
                    @if ($slug === $active)<span class="cms-tag">{{ __('Faol') }}</span><x-filament::link size="sm" icon="heroicon-m-adjustments-horizontal" :href="\App\Filament\Pages\ThemeOptions::getUrl()">{{ __('Sozlash') }}</x-filament::link>
                    @else<x-filament::button size="sm" wire:click="activate('{{ $slug }}')">{{ __('Yoqish') }}</x-filament::button>@if ($slug !== 'default'){{ ($page->removeAction)(['slug' => $slug]) }}@endif @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
