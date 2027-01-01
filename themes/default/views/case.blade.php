@extends('theme::layout')
@section('content')
    @include('theme::partials.crumbs')
    @php $m = $entry->meta ?? []; $facts = array_filter(['client' => $m['client'] ?? '', 'industry' => $m['industry'] ?? '', 'year' => $m['year'] ?? '']); $link = \App\Cms\Content\Sanitizer::url($m['project_url'] ?? ''); @endphp
    <article>
        <header class="wrap page-head"><h1>{{ $page->title }}</h1>@if ($page->excerpt)<p class="lead">{{ $page->excerpt }}</p>@endif
            @if ($facts || $link)<dl class="facts">@foreach ($facts as $k => $v)<div><dt>{{ __('site.'.$k) }}</dt><dd>{{ $v }}</dd></div>@endforeach
            @if ($link)<div><dt>{{ __('site.project_url') }}</dt><dd><a href="{{ $link }}" rel="noopener" target="_blank">{{ parse_url($link, PHP_URL_HOST) }}</a></dd></div>@endif</dl>@endif
        </header>
        @if ($entry->media)<div class="wrap cover">@include('theme::partials.img', ['m' => $entry->media, 'eager' => true, 'sizes' => '(min-width: 1200px) 1120px, 100vw'])</div>@endif
        @include('theme::partials.blocks')
    </article>
@endsection
