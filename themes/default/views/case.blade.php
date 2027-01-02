@extends('theme::layout')
@section('content')
    @php $result = \App\Cms\Content\Fields::value($page, 'result'); @endphp
    @include('theme::partials.crumbs', ['narrow' => true])
    <article>
        <header class="wrap narrow page-head">
            <h1>{{ $page->title }}</h1>
            @if ($page->excerpt)<p class="lead">{{ $page->excerpt }}</p>@endif
            @include('theme::partials.facts')
        </header>
        @if ($entry->media)<div class="wrap cover">@include('theme::partials.img', ['m' => $entry->media, 'eager' => true, 'sizes' => '(min-width: 1200px) 1120px, 100vw'])</div>@endif
        @if ($result)<section class="wrap narrow section-tight"><div class="result"><h2>{{ __('site.fields.result') }}</h2><p>{!! nl2br(e($result)) !!}</p></div></section>@endif
        @include('theme::partials.blocks')
    </article>
@endsection
