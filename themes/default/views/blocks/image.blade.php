@if ($m = $media->get((int) ($b['media_id'] ?? 0)))
<figure @class(['wrap', 'section-tight', 'narrow' => empty($b['wide'])])>@include('theme::partials.img', ['m' => $m, 'sizes' => '(min-width: 1200px) 1120px, 100vw'])@if (!empty($b['caption']))<figcaption>{{ $b['caption'] }}</figcaption>@endif</figure>
@endif
