@php $contacts = $site->contacts(); $footer = $site->menu('footer'); $widgets = $site->widgets('footer'); @endphp
<footer class="bottom">
    @if ($widgets->isNotEmpty())<div class="wrap widgets">{{ $widgets }}</div>@endif
    <div class="wrap bottom-in">
        <div>
            <p class="bottom-name">{{ $site->title() }}</p>
            @if ($text = $site->option('footer_text', $site->description()))<p>{{ $text }}</p>@endif
        </div>
        @if ($footer)
            <nav aria-label="{{ __('site.footer_menu') }}"><ul>@include('theme::partials.menu', ['items' => $footer])</ul></nav>
        @endif
        @if ($site->option('footer_contacts') && ($contacts['email'] || $contacts['phone'] || $contacts['address']))
            <address>
                @if ($contacts['phone'])<a href="tel:{{ preg_replace('/[^0-9+]/', '', $contacts['phone']) }}">{{ $contacts['phone'] }}</a>@endif
                @if ($contacts['email'])<a href="mailto:{{ $contacts['email'] }}">{{ $contacts['email'] }}</a>@endif
                @if ($contacts['address'])<span>{{ $contacts['address'] }}</span>@endif
            </address>
        @endif
    </div>
    <div class="wrap bottom-line">
        <span>© {{ now()->inSiteTime()->format('Y') }} {{ $site->title() }}</span>
        @if ($contacts['socials'])<ul>@foreach ($contacts['socials'] as $s)<li><a href="{{ $s['url'] }}" rel="noopener me" target="_blank">{{ $s['name'] }}</a></li>@endforeach</ul>@endif
        @if ($site->asksConsent())<a href="#cookies">{{ __('site.cookie.settings') }}</a>@endif
    </div>
</footer>
