<address>
    @if ($w['phone'])<a href="tel:{{ preg_replace('/[^0-9+]/', '', $w['phone']) }}">{{ $w['phone'] }}</a>@endif
    @if ($w['email'])<a href="mailto:{{ $w['email'] }}">{{ $w['email'] }}</a>@endif
    @if ($w['address'])<span>{{ $w['address'] }}</span>@endif
    @foreach ($w['socials'] as $s)<a href="{{ $s['url'] }}" rel="noopener me" target="_blank">{{ $s['name'] }}</a>@endforeach
</address>
