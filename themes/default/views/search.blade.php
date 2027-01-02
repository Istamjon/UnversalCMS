@extends('theme::layout')
@section('content')
    @include('theme::partials.crumbs', ['crumbs' => [['title' => __('site.home'), 'path' => $site->home()], ['title' => __('site.search'), 'path' => '']], 'narrow' => true])
    <div class="wrap narrow page-head"><h1>{{ __('site.search') }}</h1>
        @include('theme::partials.search-form', ['action' => \App\Cms\Content\Urls::localePrefix($site->locale).'/search', 'focus' => $query === ''])
    </div>
    <div class="wrap narrow section-tight">
        @if ($busy)<p class="lead" role="status">{{ __('site.search_busy') }}</p>
        @elseif ($query !== '' && ! $items)<p class="lead" role="status">{{ __('site.search_short') }}</p>
        @elseif ($items && $items->total() === 0)<p class="lead" role="status">{{ __('site.search_none', ['value' => $query]) }}</p>
        @elseif ($items)
            <p class="card-meta" role="status">{{ __('site.search_count', ['value' => $items->total()]) }}</p>
            <ol class="found">@foreach ($items as $item)
                <li><small>{{ __('site.types.'.$item->type->value) }}</small><h2><a href="{{ \App\Cms\Content\Urls::path($item) }}">{{ \App\Cms\Content\Search::mark($item->title, $query) }}</a></h2>
                    <p>{{ \App\Cms\Content\Search::snippet($item, $query) }}</p></li>
            @endforeach</ol>
            @if ($items->hasPages())
                <nav class="pager" aria-label="{{ __('site.pages') }}">
                    @if ($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}" rel="prev">{{ __('site.prev') }}</a>@endif
                    <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
                    @if ($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}" rel="next">{{ __('site.next') }}</a>@endif
                </nav>
            @endif
        @endif
    </div>
@endsection
