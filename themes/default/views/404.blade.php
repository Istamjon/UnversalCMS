@extends('theme::layout')
@section('content')
    <div class="wrap narrow message"><h1>{{ __('site.not_found') }}</h1><p class="lead">{{ __('site.not_found_text') }}</p>@if ($find = $site->searchUrl())@include('theme::partials.search-form', ['action' => $find, 'query' => ''])@endif<a class="btn" href="{{ $site->home() }}">{{ __('site.back_home') }}</a></div>
@endsection
