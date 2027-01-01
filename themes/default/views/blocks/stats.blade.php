<section class="wrap section"><dl class="stats">@foreach ($b['items'] ?? [] as $item)<div><dt>{{ $item['label'] ?? '' }}</dt><dd>{{ $item['value'] ?? '' }}</dd></div>@endforeach</dl></section>
