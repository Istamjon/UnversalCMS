@php $e = $item->entry; @endphp
<article class="card">
    @if ($e->media)<div class="card-img">@include('theme::partials.img', ['m' => $e->media, 'sizes' => '(min-width: 900px) 380px, 100vw'])</div>@endif
    <div class="card-body">
        @if ($item->type->value === 'post')<time datetime="{{ $item->published_at->inSiteTime()->toDateString() }}">{{ $item->published_at->inSiteTime()->format('d.m.Y') }}</time>@endif
        @if ($item->type->value === 'case' && !empty($e->meta['industry']))<p class="card-meta">{{ $e->meta['industry'] }}</p>@endif
        @if ($item->type->value === 'vacancy')<p class="card-meta">{{ !empty($e->meta['remote']) ? __('site.remote') : ($e->meta['city'] ?? '') }}</p>@endif
        <h3><a href="{{ \App\Cms\Content\Urls::path($item) }}">{{ $item->title }}</a></h3>
        @if ($item->excerpt)<p>{{ $item->excerpt }}</p>@endif
    </div>
</article>
