<ul>@foreach ($w['items'] as $item)<li><a href="{{ $item['url'] }}">{{ $item['title'] }}</a><time datetime="{{ $item['published_at'] }}">{{ $item['date'] }}</time></li>@endforeach</ul>
