@php use App\Cms\Languages; use App\Cms\Panel\Desk; @endphp
<x-filament::section :heading="__('Oxirgi o\'zgarishlar')">
    @if ($recent->isEmpty())
        <p class="cms-note">{{ __('Siz ishlagan matnlar shu yerda chiqadi.') }}</p>
    @else
        <ul class="cms-feed">
            @foreach ($recent as $t)
                <li><a href="{{ Desk::editUrl($t) }}"><span class="cms-feed-text"><b>{{ $t->title }}</b><small>{{ $t->type->label() }}, {{ $t->updated_at->diffForHumans() }}</small></span>
                    {{ Languages::mark($t->locale) }}<x-filament::badge :color="$t->isScheduled() ? 'info' : $t->status->getColor()">{{ $t->isScheduled() ? __('Rejada') : $t->status->getLabel() }}</x-filament::badge></a></li>
            @endforeach
        </ul>
    @endif
</x-filament::section>
