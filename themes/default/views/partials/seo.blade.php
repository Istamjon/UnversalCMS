<title>{{ $seo['title'] }}</title>
@if ($seo['description'])<meta name="description" content="{{ $seo['description'] }}">@endif
@if (!empty($seo['keywords']))<meta name="keywords" content="{{ $seo['keywords'] }}">@endif

<meta name="robots" content="{{ $seo['robots'] }}">
@if ($seo['canonical'])<link rel="canonical" href="{{ $seo['canonical'] }}">@endif

@foreach ($seo['alternates'] as $lang => $href)
<link rel="alternate" hreflang="{{ $lang }}" href="{{ $href }}">
@endforeach
<meta property="og:type" content="{{ $seo['og_type'] }}">
<meta property="og:site_name" content="{{ $seo['site_name'] }}">
<meta property="og:title" content="{{ $seo['og_title'] }}">
@if ($seo['og_description'])<meta property="og:description" content="{{ $seo['og_description'] }}">@endif

@if ($seo['url'])<meta property="og:url" content="{{ $seo['url'] }}">@endif

<meta property="og:locale" content="{{ $seo['og_locale'] }}">
@if ($seo['image'])<meta property="og:image" content="{{ $seo['image'] }}">@endif

<meta name="twitter:card" content="{{ $seo['twitter_card'] }}">
@foreach ($seo['schema'] as $schema)
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endforeach
