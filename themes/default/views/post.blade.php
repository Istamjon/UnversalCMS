@extends('theme::layout')
@section('content')
    @php $side = $site->widgets('sidebar'); @endphp
    @if ($side->isNotEmpty())<div class="wrap with-side"><div class="with-side-main">@endif
    @include('theme::partials.crumbs', ['narrow' => true])
    <article>
        <header class="wrap narrow page-head">
            <p class="card-meta"><time datetime="{{ $page->published_at?->inSiteTime()?->toDateString() }}">{{ $page->published_at?->inSiteTime()?->format('d.m.Y') }}</time>@foreach ($entry->categories as $c)@if ($ct = $c->translation($page->locale)) <a href="{{ $site->archiveUrl('post') }}?category={{ $ct->slug }}">{{ $ct->name }}</a>@endif @endforeach</p>
            <h1>{{ $page->title }}</h1>
            @if ($page->excerpt)<p class="lead">{{ $page->excerpt }}</p>@endif
            @include('theme::partials.facts')
        </header>
        @if ($entry->media)<div class="wrap cover">@include('theme::partials.img', ['m' => $entry->media, 'eager' => true, 'sizes' => '(min-width: 1200px) 1120px, 100vw'])</div>@endif
        @include('theme::partials.blocks')
    </article>
    @if ($side->isNotEmpty())</div><aside class="side" aria-label="{{ __('site.more') }}">{{ $side }}</aside></div>@endif
@endsection
