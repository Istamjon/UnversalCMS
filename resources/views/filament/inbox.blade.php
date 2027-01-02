@php
    use function Filament\Support\generate_icon_html;
    $icons = ['submission' => 'heroicon-o-inbox-arrow-down', 'review' => 'heroicon-o-clipboard-document-check', 'problem' => 'heroicon-o-exclamation-triangle'];
@endphp
<div class="cms-pop" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="if (open) { open = false; $refs.button.focus() }" wire:poll.120s.visible>
    <button type="button" class="cms-tool" x-ref="button" x-on:click="open = ! open" x-bind:aria-expanded="open.toString()" aria-controls="cms-inbox" title="{{ __('Bildirishnomalar') }}">
        {{ generate_icon_html('heroicon-o-bell') }}
        <span class="fi-sr-only">{{ __('Bildirishnomalar') }}{{ $unread ? ': '.__(':count ta yangi', ['count' => $unread]) : '' }}</span>
        @if ($unread)<b class="cms-tool-count" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</b>@endif
    </button>
    <section id="cms-inbox" class="cms-pop-panel cms-inbox" x-show="open" x-cloak aria-label="{{ __('Bildirishnomalar') }}">
        <header><h2>{{ __('Bildirishnomalar') }}</h2>@if ($unread)<button type="button" wire:click="readAll">{{ __('Hammasi o\'qildi') }}</button>@endif</header>
        @if ($items)
            <ul>
                @foreach ($items as $n)
                    <li wire:key="{{ $n['id'] }}"><a href="{{ $n['url'] }}" wire:click.prevent="open(@js($n['id']))" @class(['is-unread' => $n['unread'], 'is-problem' => $n['kind'] === 'problem'])>
                        {{ generate_icon_html($icons[$n['kind']]) }}
                        <span><b>{{ $n['title'] }}</b>@if ($n['text'] !== '')<small>{{ $n['text'] }}</small>@endif @if ($n['at'])<small>{{ $n['at']->diffForHumans() }}</small>@endif</span>
                        @if ($n['unread'])<i><span class="fi-sr-only">{{ __('Yangi') }}</span></i>@endif
                    </a></li>
                @endforeach
            </ul>
        @else
            <p>{{ __('Hozircha yangilik yo\'q. Yangi ariza yoki tekshiruvga yuborilgan matn shu yerda chiqadi.') }}</p>
        @endif
    </section>
</div>
