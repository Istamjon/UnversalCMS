@php $title = ($b['title'] ?? '') ?: __('site.contacts'); @endphp
<section @class(['wrap section contact', 'contact-wide' => ! empty($b['wide'])]) id="contact">
    <div><h2>{{ $title }}</h2>@if (!empty($b['text']))<p class="lead">{{ $b['text'] }}</p>@endif</div>
    {{ $site->form($b['form_id'] ?? null, $seo['url'] ?? '') }}
</section>
