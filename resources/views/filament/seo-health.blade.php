{{-- Baho yozish paytida ham yangilanadi: cmsDraft "cms-seo" hodisasini yuboradi --}}
@php $health = $this->seoHealth(); @endphp
<div class="cms-health" wire:key="seo-{{ md5(json_encode($health)) }}" x-data="{ h: @js($health) }" x-on:cms-seo.window="h = $event.detail" x-bind:data-level="h.score >= 80 ? 'good' : (h.score >= 50 ? 'mid' : 'low')">
    <p class="cms-health-head"><span id="cms-health-label">{{ __('SEO bahosi') }}</span> <b><span x-text="h.score">{{ $health['score'] }}</span><small> / 100</small></b></p>
    <div class="cms-health-bar" role="progressbar" aria-labelledby="cms-health-label" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $health['score'] }}" x-bind:aria-valuenow="h.score"><i style="width: {{ $health['score'] }}%" x-bind:style="{ width: h.score + '%' }"></i></div>
    <ul>
        <template x-for="item in h.items.filter((i) => !i.ok)" x-bind:key="item.text"><li x-text="item.text"></li></template>
    </ul>
    <details x-show="h.items.some((i) => i.ok)">
        <summary x-text="@js(__(':count ta band joyida')).replace(':count', h.items.filter((i) => i.ok).length)"></summary>
        <ul class="is-ok"><template x-for="item in h.items.filter((i) => i.ok)" x-bind:key="item.text"><li x-text="item.text"></li></template></ul>
    </details>
</div>
