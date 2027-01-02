@extends('theme::layout')
@section('content')
    @include('theme::partials.crumbs')
    @if (!$isHome && ($blocks[0]['type'] ?? '') !== 'hero')
        <div class="wrap page-head"><h1>{{ $page->title }}</h1>@if ($page->excerpt)<p class="lead">{{ $page->excerpt }}</p>@endif</div>
    @endif
    @include('theme::partials.blocks')
    @if (! $isHome && ($facts = trim(view('theme::partials.facts', ['page' => $page])->render())) !== '')<div class="wrap section-tight page-facts">{!! $facts !!}</div>@endif
@endsection
