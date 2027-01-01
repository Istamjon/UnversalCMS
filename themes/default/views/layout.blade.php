@php
    $primary = $site->color('primary', '#0D535F');
    $accent = $site->color('accent', '#E4A23C');
    $radius = in_array($site->option('radius'), ['0px', '8px', '16px'], true) ? $site->option('radius') : '8px';
    $scheme = in_array($site->option('scheme'), ['light', 'dark'], true) ? $site->option('scheme') : 'auto';
@endphp
<!doctype html>
<html lang="{{ $site->hreflang() }}" data-scheme="{{ $scheme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('theme::partials.seo')
    <link rel="icon" href="{{ $site->favicon() }}">
    <link rel="preload" href="/themes/default/fonts/onest-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ $site->asset('site.css') }}">
    <style>:root{--primary:{{ $primary }};--on-primary:{{ $site::readable($primary) }};--accent:{{ $accent }};--on-accent:{{ $site::readable($accent) }};--radius:{{ $radius }}}</style>
</head>
<body>
    <a class="skip" href="#main">{{ __('site.skip') }}</a>
    @if (!empty($preview))<p class="preview-bar" role="status">{{ __('site.preview') }}</p>@endif
    @include('theme::partials.header')
    <main id="main">@yield('content')</main>
    @include('theme::partials.footer')
    <script src="{{ $site->asset('site.js') }}" defer></script>
</body>
</html>
