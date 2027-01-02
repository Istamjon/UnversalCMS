@extends('theme::layout')
@section('content')
    @php $side = $site->widgets('sidebar'); @endphp
    @include('theme::partials.crumbs', ['crumbs' => [['title' => __('site.home'), 'path' => $site->home()], ['title' => $title, 'path' => '']]])
    <div class="wrap page-head"><h1>{{ $title }}</h1>
        @if ($categories->isNotEmpty())
            <ul class="tags"><li><a href="{{ $site->archiveUrl($type->value) }}" @if(!$category) aria-current="page" @endif>{{ __('site.all') }}</a></li>
            @foreach ($categories as $c)<li><a href="{{ $site->archiveUrl($type->value) }}?category={{ $c->slug }}" @if($category?->id === $c->id) aria-current="page" @endif>{{ $c->name }}</a></li>@endforeach</ul>
        @endif
    </div>
    @if ($side->isNotEmpty())<div class="wrap with-side"><div class="with-side-main">@endif
    <div class="wrap section-tight">
        @if ($items->isEmpty())<p class="lead">{{ __($type->value === 'vacancy' ? 'site.jobs_empty' : 'site.empty') }}</p>@else
        <div class="grid">@foreach ($items as $item)@include('theme::partials.card', ['heading' => 'h2'])@endforeach</div>@endif
        @if ($items->hasPages())
            <nav class="pager" aria-label="{{ __('site.pages') }}">
                @if ($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}" rel="prev">{{ __('site.prev') }}</a>@endif
                <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
                @if ($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}" rel="next">{{ __('site.next') }}</a>@endif
            </nav>
        @endif
    </div>
    @if ($side->isNotEmpty())</div><aside class="side" aria-label="{{ __('site.more') }}">{{ $side }}</aside></div>@endif
@endsection
