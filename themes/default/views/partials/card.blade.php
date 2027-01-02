@php $e = $item->entry; $tag = $heading ?? 'h3'; @endphp
<article class="card">
    @if ($e->media)<div class="card-img">@include('theme::partials.img', ['m' => $e->media, 'sizes' => '(min-width: 900px) 380px, 100vw'])</div>@endif
    <div class="card-body">
        @if ($item->type->value === 'post')<time datetime="{{ $item->published_at->inSiteTime()->toDateString() }}">{{ $item->published_at->inSiteTime()->format('d.m.Y') }}</time>@endif
        <{{ $tag }}><a href="{{ \App\Cms\Content\Urls::path($item) }}">{{ $item->title }}</a></{{ $tag }}>
        @if ($item->type->value === 'vacancy')@php $about = array_filter([\App\Cms\Content\Fields::value($item, 'location'), \App\Cms\Content\Fields::value($item, 'remote') ? __('site.fields.remote') : null, ($work = \App\Cms\Content\Fields::value($item, 'employment')) ? __('site.employment.'.$work) : null, \App\Cms\Content\Fields::salary($item)]); @endphp
        @if ($about)<p class="card-meta">{{ implode(' · ', $about) }}</p>@endif @endif
        @if ($item->type->value === 'case')@php $about = array_filter([\App\Cms\Content\Fields::value($item, 'client'), \App\Cms\Content\Fields::value($item, 'industry')]); @endphp
        @if ($about)<p class="card-meta">{{ implode(' · ', $about) }}</p>@endif @endif
        @if ($item->excerpt)<p>{{ $item->excerpt }}</p>@endif
    </div>
</article>
