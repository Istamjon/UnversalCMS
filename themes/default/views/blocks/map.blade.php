@if ($src = \App\Cms\Content\MapEmbed::url($b['url'] ?? ''))
<section class="wrap section">@if (!empty($b['title']))<h2>{{ $b['title'] }}</h2>@endif<div class="map"><iframe src="{{ $src }}" title="{{ ($b['title'] ?? '') ?: __('site.map') }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div></section>
@endif
