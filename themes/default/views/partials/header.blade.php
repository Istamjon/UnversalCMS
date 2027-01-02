@php $menu = $site->menu('header'); $languages = $site->languages(); $here = rtrim(request()->getPathInfo(), '/') ?: '/'; @endphp
<header class="top">
    <div class="wrap top-in">
        <a class="brand" href="{{ $site->home() }}">
            @if ($site->logo())
                <picture>
                    <img class="logo-light" src="{{ $site->logo() }}" alt="{{ $site->title() }}" height="36">
                    <img class="logo-dark" src="{{ $site->logo(true) }}" alt="" height="36">
                </picture>
            @else
                <span>{{ $site->title() }}</span>
            @endif
        </a>
        <button class="burger" type="button" aria-expanded="false" aria-controls="nav"><span></span><b class="sr">{{ __('site.menu') }}</b></button>
        <nav id="nav" aria-label="{{ __('site.menu') }}">
            <ul class="menu">
                @include('theme::partials.menu', ['items' => $menu])
            </ul>
            @if (count($languages) > 1)
                <ul class="langs" aria-label="{{ __('site.language') }}">
                    @foreach ($languages as $l)
                        <li><a href="{{ $l['url'] }}" hreflang="{{ $l['code'] }}" lang="{{ $l['code'] }}" title="{{ $l['name'] }}" @if($l['current']) aria-current="true" @endif>@if ($l['flag'] ?? null)<img src="{{ $l['flag'] }}" alt="{{ $l['name'] }}" width="24" height="18">@else{{ mb_strtoupper($l['code']) }}@endif</a></li>
                    @endforeach
                </ul>
            @endif
            @if ($find = $site->searchUrl())<a class="find" href="{{ $find }}" title="{{ __('site.search') }}"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4 4"/></svg><span>{{ __('site.search') }}</span></a>@endif
            @if ($site->option('header_cta'))
                <a class="btn small" href="{{ \App\Cms\Content\Sanitizer::url($site->option('header_cta_url')) }}">{{ $site->option('header_cta_label') }}</a>
            @endif
        </nav>
    </div>
</header>
