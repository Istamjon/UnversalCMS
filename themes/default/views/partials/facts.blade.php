@php [$long, $facts] = collect(\App\Cms\Content\Fields::show($page))->partition(fn ($f) => in_array($f['type'], ['textarea', 'media'], true)); @endphp
@if ($facts->isNotEmpty() || ! empty($lead))
<dl class="facts">@foreach ($lead ?? [] as $label => $text)<div><dt>{{ $label }}</dt><dd>{{ $text }}</dd></div>@endforeach
@foreach ($facts as $f)<div><dt>{{ $f['label'] }}</dt><dd>@if ($f['url'])<a href="{{ $f['url'] }}"@if (str_starts_with($f['url'], 'http')) rel="noopener" target="_blank"@endif>{{ $f['text'] }}</a>@else{{ $f['text'] }}@endif</dd></div>@endforeach</dl>
@endif
@foreach ($long as $f)
<div class="fact-long"><h2>{{ $f['label'] }}</h2>@if ($f['media'] && $f['media']->isImage())@include('theme::partials.img', ['m' => $f['media'], 'sizes' => '(min-width: 808px) 760px, 100vw'])@elseif ($f['media'])<a href="{{ $f['url'] }}">{{ $f['text'] }}</a>@else<p>{!! nl2br(e($f['text'])) !!}</p>@endif</div>
@endforeach
