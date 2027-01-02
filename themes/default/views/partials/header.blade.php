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
                @foreach ($menu as $item)
                    <li @class(['has-sub' => $item['children']])>
                        <a href="{{ $item['url'] }}" @if($item['url'] === $here) aria-current="page" @endif @if($item['new_tab']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>
                        @if ($item['children'])
                            <ul>
                                @foreach ($item['children'] as $child)
                                    <li><a href="{{ $child['url'] }}" @if($child['url'] === $here) aria-current="page" @endif @if($child['new_tab']) target="_blank" rel="noopener" @endif>{{ $child['label'] }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if (count($languages) > 1)
                <ul class="langs" aria-label="{{ __('site.language') }}">
                    @foreach ($languages as $l)
                        <li><a href="{{ $l['url'] }}" hreflang="{{ $l['code'] }}" lang="{{ $l['code'] }}" title="{{ $l['name'] }}" @if($l['current']) aria-current="true" @endif>@if ($l['flag'] ?? null)<img src="{{ $l['flag'] }}" alt="{{ $l['name'] }}" width="24" height="18">@else{{ mb_strtoupper($l['code']) }}@endif</a></li>
                    @endforeach
                </ul>
            @endif
            @if ($site->option('header_cta'))
                <a class="btn small" href="{{ \App\Cms\Content\Sanitizer::url($site->option('header_cta_url')) }}">{{ $site->option('header_cta_label') }}</a>
            @endif
        </nav>
    </div>
</header>
