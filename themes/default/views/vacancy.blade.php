@extends('theme::layout')
@section('content')
    @php
        $closed = \App\Cms\Content\Fields::expired($page);
        $salary = \App\Cms\Content\Fields::salary($page);
        $form = $closed ? null : \App\Cms\Content\Fields::value($page, 'form_id');
    @endphp
    @include('theme::partials.crumbs', ['narrow' => true])
    <article>
        <header class="wrap narrow page-head">
            <h1>{{ $page->title }}</h1>
            @if ($page->excerpt)<p class="lead">{{ $page->excerpt }}</p>@endif
            @if ($closed)<p class="notice" role="status">{{ __('site.job_closed') }} <a href="{{ $site->archiveUrl('vacancy') }}">{{ __('site.types.vacancy') }}</a></p>@endif
            @include('theme::partials.facts', ['lead' => $salary !== '' ? [__('site.salary') => $salary] : []])
            @if ($form)<p><a class="btn" href="#apply">{{ __('site.apply') }}</a></p>@endif
        </header>
        @if ($entry->media)<div class="wrap cover">@include('theme::partials.img', ['m' => $entry->media, 'eager' => true, 'sizes' => '(min-width: 1200px) 1120px, 100vw'])</div>@endif
        @include('theme::partials.blocks')
    </article>
    @if ($form)<section class="wrap narrow section" id="apply"><h2>{{ __('site.apply') }}</h2><div class="apply-form">{{ $site->form($form, $seo['url'] ?? '') }}</div></section>@endif
@endsection
