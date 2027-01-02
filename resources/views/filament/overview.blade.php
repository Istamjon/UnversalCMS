@php
    use App\Cms\Languages;
    use App\Cms\Panel\Desk;
    use function Filament\Support\generate_icon_html;
    $active = array_filter($queues, fn ($q) => $q['count'] > 0);
    $icons = ['submissions' => 'heroicon-o-inbox-arrow-down', 'review' => 'heroicon-o-check-badge', 'drafts' => 'heroicon-o-pencil-square', 'sent' => 'heroicon-o-paper-airplane', 'missing' => 'heroicon-o-language'];
    $left = count(array_filter($setup, fn ($s) => ! $s['done']));
@endphp
<x-filament-widgets::widget>
    <div class="cms-dash">
        {{-- Nima kutmoqda: bir qarashda soni, bosilsa o'sha ishlar. Yangi saytda nollar o'rniga boshlash ro'yxati turadi. --}}
        @if ($queues && ($active || ! $setup))
            <section class="cms-today" aria-label="{{ __('Kutayotgan ishlar') }}">
                @foreach ($queues as $key => $queue)
                    <a @class(['cms-today-item', 'is-zero' => ! $queue['count']]) @if ($queue['count']) href="{{ count($queue['links']) === 1 ? $queue['links'][0]['url'] : '#cms-'.$key }}" @endif>
                        <span class="cms-tile">{{ generate_icon_html($icons[$key]) }}</span><b>{{ $queue['count'] }}</b><span>{{ $queue['label'] }}</span>
                    </a>
                @endforeach
            </section>
        @endif

        @if ($setup)
            <x-filament::section class="cms-dash-wide" :heading="__('Saytni ishga tushirish')" :description="__(':done / :count bajarildi', ['done' => count($setup) - $left, 'count' => count($setup)])">
                <x-slot name="afterHeader"><x-filament::link tag="button" color="gray" wire:click="hideSetup">{{ __('Yashirish') }}</x-filament::link></x-slot>
                <ol class="cms-setup">
                    @foreach ($setup as $step)
                        <li @class(['is-done' => $step['done']])>{{ generate_icon_html($step['done'] ? 'heroicon-m-check-circle' : 'heroicon-o-ellipsis-horizontal-circle') }}
                            @if ($step['done'])<span>{{ $step['label'] }}<span class="fi-sr-only">, {{ __('bajarildi') }}</span></span>@else<a href="{{ $step['url'] }}">{{ $step['label'] }}</a>@endif</li>
                    @endforeach
                </ol>
            </x-filament::section>
        @endif

        <div class="cms-dash-main">
            @foreach ($active as $key => $queue)
                <x-filament::section :heading="$queue['label']" id="cms-{{ $key }}">
                    <ul class="cms-feed">
                        @foreach ($queue['rows'] as $row)
                            <li>
                                @if (isset($row['add']))
                                    <div><span class="cms-feed-text"><b>{{ $row['title'] }}</b><small>{{ $row['text'] }}</small></span>
                                        <span class="cms-flags">@foreach ($row['add'] as $add)@php $name = __(':value: tarjima qo\'shish', ['value' => $languages[$add['locale']]]); @endphp<a class="cms-lang" aria-label="{{ $name }}" title="{{ $name }}" href="{{ $add['url'] }}">{{ Languages::mark($add['locale']) }}</a>@endforeach</span></div>
                                @else
                                    <a href="{{ $row['url'] }}"><span class="cms-feed-text"><b>{{ $row['title'] }}</b><small>{{ $row['text'] }}</small></span>
                                        @isset($row['locale']){{ Languages::mark($row['locale']) }}@endisset<small>{{ $row['at']->diffForHumans() }}</small></a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    <p class="cms-more">@foreach ($queue['links'] as $link)<a href="{{ $link['url'] }}">{{ $link['label'] }} ({{ $link['count'] }})</a>@endforeach</p>
                </x-filament::section>
            @endforeach
            {{-- Navbat qisqa bo'lsa, chap ustun bo'sh qolmasin --}}
            @if (count($active) < 2)@include('filament.overview-recent')@endif
        </div>

        <div class="cms-dash-side">
            @if ($health)
                <x-filament::section :heading="__('Sayt holati')">
                    <ul class="cms-state">
                        @foreach ($health as $row)
                            <li><a href="{{ $row['url'] }}"><span>{{ $row['label'] }}</span><span class="cms-state-{{ $row['state'] }}">{{ generate_icon_html(['ok' => 'heroicon-m-check-circle', 'warn' => 'heroicon-m-exclamation-circle', 'bad' => 'heroicon-m-x-circle'][$row['state']]) }}{{ $row['value'] }}</span></a></li>
                        @endforeach
                    </ul>
                </x-filament::section>
            @endif
            <section class="cms-types" aria-label="{{ __('Nashr holati') }}">
                @foreach ($published as ['type' => $type, 'total' => $all, 'live' => $live])
                    @php $resource = Desk::resource($type); @endphp
                    <div class="cms-type">
                        <a class="cms-type-head" href="{{ $resource::getUrl() }}"><span class="cms-tile">{{ generate_icon_html($resource::getNavigationIcon()) }}</span><span>{{ $type->plural() }}</span><b>{{ $all }}</b></a>
                        @if ($all)
                            <p class="cms-note">{{ __('Hozir saytda') }}</p>
                            <ul>
                                @foreach ($live as $code => $n)
                                    <li>{{ Languages::mark($code) }}<span class="cms-bar" aria-hidden="true"><i style="width:{{ round($n / $all * 100) }}%"></i></span><small>{{ $n }} / {{ $all }}</small></li>
                                @endforeach
                            </ul>
                        @elseif ($resource::canCreate())
                            <p class="cms-more"><a href="{{ $resource::getUrl('create') }}">{{ __('Birinchisini yarating') }}</a></p>
                        @endif
                    </div>
                @endforeach
            </section>
            @if (count($active) >= 2)@include('filament.overview-recent')@endif
        </div>
    </div>
</x-filament-widgets::widget>
