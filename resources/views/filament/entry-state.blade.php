@php
    $livewire = $this;
    $language = \App\Cms\Languages::mark($livewire->lang);
    $translation = method_exists($livewire, 'translation') ? $livewire->translation() : null;
    $path = $translation ? \App\Cms\Content\Urls::path($translation) : null;
@endphp
<div class="cms-entry-state">
    @if (! $translation && method_exists($livewire, 'translation'))
        <p class="cms-note">{{ $language }} Tarjima yo'q. Saqlansa, yaratiladi.</p>
    @elseif (! $translation)
        <p class="cms-note">{{ $language }} Boshqa tillar saqlangach ochiladi.</p>
    @elseif ($translation->isScheduled())
        <p class="cms-note">{{ $translation->published_at->inSiteTime()->format('d.m.Y H:i') }} da nashr qilinadi: {{ $path }}</p>
    @elseif ($translation->isLive())
        <a href="{{ $path }}" target="_blank" rel="noopener" class="cms-live"><span>Saytda</span>{{ $path }}</a>
    @else
        <p class="cms-note">Saytda yo'q: {{ $path }}</p>
    @endif
</div>
