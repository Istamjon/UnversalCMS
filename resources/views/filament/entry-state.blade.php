@php
    $livewire = $this;
    $language = \App\Cms\Languages::mark($livewire->lang);
    $translation = method_exists($livewire, 'translation') ? $livewire->translation() : null;
    $path = $translation ? \App\Cms\Content\Urls::path($translation) : null;
@endphp
<div class="cms-entry-state">
    @if (! $translation && method_exists($livewire, 'translation'))
        <p class="cms-note">{{ $language }} {{ __('Tarjima yo\'q. Saqlansa, yaratiladi.') }}</p>
    @elseif (! $translation)
        <p class="cms-note">{{ $language }} {{ __('Boshqa tillar saqlangach ochiladi.') }}</p>
    @elseif ($translation->isScheduled())
        <p class="cms-note">{{ __(':value da nashr qilinadi: :value2', ['value' => $translation->published_at->inSiteTime()->format('d.m.Y H:i'), 'value2' => $path]) }}</p>
    @elseif ($translation->isLive())
        <a href="{{ $path }}" target="_blank" rel="noopener" class="cms-live"><span>{{ __('Saytda') }}</span>{{ $path }}</a>
    @else
        <p class="cms-note">{{ __('Saytda yo\'q: :value', ['value' => $path]) }}</p>
    @endif
</div>
