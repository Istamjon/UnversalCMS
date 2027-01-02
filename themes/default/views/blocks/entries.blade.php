@php $type = in_array($b['type'] ?? '', ['post', 'case', 'vacancy'], true) ? $b['type'] : 'post'; $items = \App\Cms\Content\Blocks::latest($type, $site->locale, (int) ($b['limit'] ?? 3)); @endphp
@if ($items->isNotEmpty())
<section class="wrap section"><div class="section-head"><h2>{{ ($b['title'] ?? '') ?: __('site.types.'.$type) }}</h2><a href="{{ $site->archiveUrl($type) }}">{{ __('site.all') }}</a></div><div class="grid">@foreach ($items as $item)@include('theme::partials.card')@endforeach</div></section>
@endif
