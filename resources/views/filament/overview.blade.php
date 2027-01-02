@php
    use App\Cms\Languages;
    use App\Filament\Widgets\Overview;
    use function Filament\Support\generate_icon_html;
@endphp
<x-filament-widgets::widget>
    <div class="cms-dash">
        {{-- Har tur uchun: jami nechta va har tilda nechtasi saytda --}}
        <section class="cms-types" aria-label="{{ __('Nashr holati') }}">
            @foreach ($types as $type)
                @php $resource = Overview::resource($type); $all = (int) ($totals[$type->value] ?? 0); @endphp
                <div class="cms-type">
                    <a class="cms-type-head" href="{{ $resource::getUrl() }}">
                        <span class="cms-tile">{{ generate_icon_html($resource::getNavigationIcon()) }}</span>
                        <span>{{ $type->plural() }}</span><b>{{ $all }}</b>
                    </a>
                    <ul>
                        @foreach ($languages as $code => $name)
                            @php $n = $matrix[$type->value][$code]; @endphp
                            <li>{{ Languages::mark($code) }}<span class="cms-bar" aria-hidden="true"><i style="width:{{ $all ? round($n / $all * 100) : 0 }}%"></i></span><small>{{ $n }} / {{ $all }}<span class="fi-sr-only"> {{ __('saytda') }}</span></small></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </section>

        <x-filament::section :heading="__('Oxirgi o\'zgarishlar')" class="cms-dash-main">
            @if ($recent->isEmpty())
                <p class="cms-note">{{ __('Kontent yo\'q. "Yangi sahifa" bilan boshlang.') }}</p>
            @else
                <ul class="cms-feed">
                    @foreach ($recent as $t)
                        <li>
                            <a href="{{ Overview::editUrl($t) }}">
                                <span class="cms-tile">{{ generate_icon_html(Overview::resource($t->type)::getNavigationIcon()) }}</span>
                                <span class="cms-feed-text"><b>{{ $t->title }}</b><small>{{ $t->type->label() }}, {{ $t->updated_at->diffForHumans() }}</small></span>
                                {{ Languages::mark($t->locale) }}
                                <x-filament::badge :color="$t->isScheduled() ? 'info' : $t->status->getColor()">{{ $t->isScheduled() ? __('Rejada') : $t->status->getLabel() }}</x-filament::badge>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>

        <div class="cms-dash-side">
            @if ($submissions->isNotEmpty())
                <x-filament::section :heading="__('Yangi arizalar')">
                    <ul class="cms-feed">@foreach ($submissions as $s)<li><a href="{{ \App\Filament\Resources\Submissions\SubmissionResource::getUrl() }}"><span class="cms-feed-text"><b>{{ $s->name }}</b><small>{{ \Illuminate\Support\Str::limit($s->message, 60) }}</small></span><small>{{ $s->created_at->diffForHumans() }}</small></a></li>@endforeach</ul>
                </x-filament::section>
            @endif
            @if ($review->isNotEmpty())
                <x-filament::section :heading="__('Tekshiruvda')">
                    <ul class="cms-feed">@foreach ($review as $t)<li><a href="{{ Overview::editUrl($t) }}"><span class="cms-feed-text"><b>{{ $t->title }}</b><small>{{ $t->type->label() }}</small></span>{{ Languages::mark($t->locale) }}</a></li>@endforeach</ul>
                </x-filament::section>
            @endif
            @if ($missing->isNotEmpty())
                <x-filament::section :heading="__('Tarjima kutmoqda')" :description="__('Tilni tanlang')">
                    <ul class="cms-feed">
                        @foreach ($missing as $entry)
                            <li><div><span class="cms-feed-text"><b>{{ $entry->label() }}</b><small>{{ $entry->type->label() }}</small></span>
                                <span class="cms-flags">@foreach ($languages as $code => $name)@unless ($entry->translation($code))<a class="cms-lang cms-lang-add" aria-label="{{ __(':value: tarjima qo\'shish', ['value' => $name]) }}" title="{{ __(':value: tarjima qo\'shish', ['value' => $name]) }}" href="{{ Overview::resource($entry->type)::getUrl('edit', ['record' => $entry, 'lang' => $code]) }}">{{ Languages::mark($code) }}</a>@endunless @endforeach</span></div></li>
                        @endforeach
                    </ul>
                </x-filament::section>
            @endif
            @if ($submissions->isEmpty() && $review->isEmpty() && $missing->isEmpty())
                <x-filament::section :heading="__('Navbatdagi ishlar')"><p class="cms-note">{{ __('Yo\'q. Hammasi tarjima qilingan va tekshirilgan.') }}</p></x-filament::section>
            @endif
        </div>
    </div>
</x-filament-widgets::widget>
