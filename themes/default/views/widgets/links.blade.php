<ul>@foreach ($w['items'] as $item)<li><a href="{{ $item['url'] }}" @if($item['new_tab']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a></li>@endforeach</ul>
