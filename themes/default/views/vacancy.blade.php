@extends('theme::layout')
@section('content')
    @include('theme::partials.crumbs', ['narrow' => true])
    @php
        $m = $entry->meta ?? [];
        $until = !empty($m['valid_through']) ? \Illuminate\Support\Carbon::parse($m['valid_through'], config('cms.timezone'))->endOfDay() : null;
        $money = fn ($v) => number_format((float) $v, 0, '.', ' ');
        $salary = !empty($m['salary_from']) ? (!empty($m['salary_to']) ? $money($m['salary_from']).' - '.$money($m['salary_to']) : $money($m['salary_from']).'+').' '.($m['salary_currency'] ?? 'UZS') : '';
    @endphp
    <article>
        <header class="wrap narrow page-head"><h1>{{ $page->title }}</h1>@if ($page->excerpt)<p class="lead">{{ $page->excerpt }}</p>@endif
            @if ($until?->isPast())<p class="notice">{{ __('site.closed') }}</p>@endif
            <dl class="facts">
                @if (!empty($m['remote']) || !empty($m['city']))<div><dt>{{ __('site.city') }}</dt><dd>{{ !empty($m['remote']) ? __('site.remote') : $m['city'] }}</dd></div>@endif
                @if (!empty($m['employment_type']))<div><dt>{{ __('site.employment') }}</dt><dd>{{ __('site.employment_types.'.$m['employment_type']) }}</dd></div>@endif
                @if ($salary)<div><dt>{{ __('site.salary') }}</dt><dd>{{ $salary }}</dd></div>@endif
                @if ($until)<div><dt>{{ __('site.valid_through') }}</dt><dd>{{ $until->format('d.m.Y') }}</dd></div>@endif
            </dl>
        </header>
        @include('theme::partials.blocks')
        @if (!$until?->isPast() && !collect($blocks)->contains('type', 'contact_form'))
            @include('theme::blocks.contact_form', ['b' => ['title' => __('site.apply')]])
        @endif
    </article>
@endsection
