@if (count($crumbs) > 1)
<nav @class(['crumbs wrap', 'narrow' => $narrow ?? false]) aria-label="{{ __('site.path') }}"><ol>@foreach ($crumbs as $c)<li>@if ($loop->last)<span aria-current="page">{{ $c['title'] }}</span>@else<a href="{{ $c['path'] }}">{{ $c['title'] }}</a>@endif</li>@endforeach</ol></nav>
@endif
