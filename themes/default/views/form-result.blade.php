@extends('theme::layout')
@section('content')
    <div class="wrap narrow message"><h1>{{ $message }}</h1>@if ($errorList)<ul>@foreach ($errorList as $e)<li>{{ $e }}</li>@endforeach</ul>@endif<a class="btn" href="{{ $site->home() }}">{{ __('site.back_home') }}</a></div>
@endsection
