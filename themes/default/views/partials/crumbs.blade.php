@if (count($crumbs) > 1)
<nav class="crumbs wrap" aria-label="breadcrumb"><ol>@foreach ($crumbs as $c)<li>@if ($loop->last)<span aria-current="page">{{ $c['title'] }}</span>@else<a href="{{ $c['path'] }}">{{ $c['title'] }}</a>@endif</li>@endforeach</ol></nav>
@endif
