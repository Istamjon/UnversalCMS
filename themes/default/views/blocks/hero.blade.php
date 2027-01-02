@php $m = $media->get((int) ($b['media_id'] ?? 0)); $tag = $first ? 'h1' : 'h2'; @endphp
<section @class(['hero', 'has-img' => $m])>
    <div class="wrap hero-in">
        <div class="hero-text">
            <{{ $tag }}>{{ $b['title'] ?? '' }}</{{ $tag }}>
            @if (!empty($b['text']))<p class="lead">{{ $b['text'] }}</p>@endif
            <div class="btns">
                @if (!empty($b['button_label']))<a class="btn" href="{{ $b['button_url'] ?? '#' }}">{{ $b['button_label'] }}</a>@endif
                @if (!empty($b['second_label']))<a class="btn ghost" href="{{ $b['second_url'] ?? '#' }}">{{ $b['second_label'] }}</a>@endif
            </div>
        </div>
        @if ($m)<div class="hero-img">@include('theme::partials.img', ['m' => $m, 'eager' => $first, 'sizes' => '(min-width: 900px) 560px, 100vw'])</div>@endif
    </div>
</section>
