@extends('install.layout')
@section('body')
<div class="card"><h1>{{ __('install.done') }}</h1><p class="m">{{ __('install.done_text') }}</p><a class="btn" href="/admin">{{ __('install.open_admin') }}</a></div>
@endsection
