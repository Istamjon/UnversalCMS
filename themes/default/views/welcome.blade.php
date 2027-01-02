@extends('theme::layout')
@section('content')
    <div class="wrap narrow message"><h1>{{ __('site.welcome') }}</h1><p class="lead">{{ __('site.welcome_text') }}</p><a class="btn" href="/admin">{{ __('site.open_admin') }}</a></div>
@endsection
