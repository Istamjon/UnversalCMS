<x-filament-widgets::widget>
    <div class="cms-dash">
        <x-filament::section heading="Nashr holati" description="Har tilda nechta yozuv saytda ko'rinib turibdi">
            <div class="cms-scroll"><table class="cms-table cms-matrix">
                <thead><tr><td></td>@foreach ($languages as $code => $name)<th scope="col">{{ \App\Cms\Languages::mark($code) }}</th>@endforeach</tr></thead>
                <tbody>@foreach (\App\Enums\EntryType::cases() as $type)<tr><th scope="row">{{ $type->plural() }}</th>@foreach ($languages as $code => $name)@php $n = $matrix[$type->value][$code]; $all = (int) ($totals[$type->value] ?? 0); @endphp<td @class(['is-full' => $all && $n >= $all, 'is-part' => $n < $all])>{{ $n }}<small> / {{ $all }}</small></td>@endforeach</tr>@endforeach</tbody>
            </table></div>
        </x-filament::section>
        @if ($submissions->isNotEmpty())
            <x-filament::section heading="Yangi arizalar"><ul class="cms-list">@foreach ($submissions as $s)<li><a href="{{ \App\Filament\Resources\Submissions\SubmissionResource::getUrl() }}"><b>{{ $s->name }}</b> {{ \Illuminate\Support\Str::limit($s->message, 70) }}</a><small>{{ $s->created_at->diffForHumans() }}</small></li>@endforeach</ul></x-filament::section>
        @endif
        @if ($review->isNotEmpty())
            <x-filament::section heading="Tekshiruvda"><ul class="cms-list">@foreach ($review as $t)<li><a href="{{ \App\Filament\Widgets\Overview::editUrl($t) }}"><b>{{ $t->title }}</b></a><small>{{ \App\Cms\Languages::mark($t->locale) }} {{ $t->type->label() }}</small></li>@endforeach</ul></x-filament::section>
        @endif
        <x-filament::section heading="Oxirgi o'zgarishlar">
            @if ($recent->isEmpty())<p>Hali kontent yo'q.</p>@if ($user->allows('content.edit'))<p><x-filament::button tag="a" :href="\App\Filament\Resources\Pages\PageResource::getUrl('create')">Birinchi sahifani yaratish</x-filament::button></p>@endif
            @else<ul class="cms-list">@foreach ($recent as $t)<li><a href="{{ \App\Filament\Widgets\Overview::editUrl($t) }}"><b>{{ $t->title }}</b></a><small>{{ \App\Cms\Languages::mark($t->locale) }} {{ $t->status->getLabel() }}, {{ $t->updated_at->diffForHumans() }}</small></li>@endforeach</ul>@endif
        </x-filament::section>
    </div>
</x-filament-widgets::widget>
