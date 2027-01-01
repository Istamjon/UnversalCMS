@if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $b['url'] ?? '', $v))
<section class="wrap narrow section"><div class="video"><iframe src="https://www.youtube-nocookie.com/embed/{{ $v[1] }}" title="{{ $b['title'] ?? 'Video' }}" loading="lazy" allowfullscreen allow="encrypted-media; picture-in-picture"></iframe></div></section>
@endif
