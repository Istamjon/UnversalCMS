<section class="wrap section">
    @if (!empty($b['title']))<h2>{{ $b['title'] }}</h2>@endif
    <div class="features">@foreach ($b['items'] ?? [] as $item)<div>@if ($m = $media->get((int) ($item['media_id'] ?? 0)))<div class="feature-icon">@include('theme::partials.img', ['m' => $m, 'sizes' => '64px'])</div>@endif<h3>@if (!empty($item['url']))<a href="{{ $item['url'] }}">{{ $item['title'] ?? '' }}</a>@else{{ $item['title'] ?? '' }}@endif</h3><p>{{ $item['text'] ?? '' }}</p></div>@endforeach</div>
</section>
