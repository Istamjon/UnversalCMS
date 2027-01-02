@extends('theme::layout')
@section('content')
    <div class="wrap narrow message"><h1>{{ __('site.not_found') }}</h1><p class="lead">{{ __('site.not_found_text') }}</p><a class="btn" href="{{ $site->home() }}">{{ __('site.back_home') }}</a></div>
@endsection
