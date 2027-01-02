@php
    use App\Cms\Languages;
    use App\Cms\Panel\Preferences;
    use function Filament\Support\generate_icon_html;
    $current = app()->getLocale();
    $flag = fn (string $code) => new \Illuminate\Support\HtmlString('<img class="cms-flag" src="'.e(Languages::flag($code)).'" alt="" width="24" height="18">');
@endphp
{{-- Panel tili: kontent tiliga tegmaydi --}}
<div class="cms-pop" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="if (open) { open = false; $refs.button.focus() }">
    <button type="button" class="cms-tool cms-tool-lang" x-ref="button" x-on:click="open = ! open" x-bind:aria-expanded="open.toString()" aria-controls="cms-panel-locale" title="{{ __('Panel tili') }}">
        {{ $flag($current) }}{{ generate_icon_html('heroicon-m-chevron-down') }}
        <span class="fi-sr-only">{{ __('Panel tili') }}: {{ Preferences::LOCALES[$current] ?? $current }}</span>
    </button>
    <form id="cms-panel-locale" class="cms-pop-panel cms-locales" method="post" action="{{ route('filament.admin.locale') }}" x-show="open" x-cloak>
        @csrf
        @foreach (Preferences::LOCALES as $code => $name)
            <button name="locale" value="{{ $code }}" lang="{{ $code }}" @if ($code === $current) aria-current="true" @endif>{{ $flag($code) }}<span>{{ $name }}</span>@if ($code === $current){{ generate_icon_html('heroicon-m-check') }}@endif</button>
        @endforeach
    </form>
</div>
<button type="button" class="cms-tool" x-data="{ dark: @js(__('Qorong\'i mavzuga o\'tish')), light: @js(__('Yorug\' mavzuga o\'tish')) }"
    x-on:click="$dispatch('theme-changed', $store.theme === 'dark' ? 'light' : 'dark')" x-bind:aria-label="$store.theme === 'dark' ? light : dark" x-bind:title="$store.theme === 'dark' ? light : dark">
    <span class="cms-moon">{{ generate_icon_html('heroicon-o-moon') }}</span><span class="cms-sun">{{ generate_icon_html('heroicon-o-sun') }}</span>
</button>
@livewire(\App\Filament\Livewire\Inbox::class)
