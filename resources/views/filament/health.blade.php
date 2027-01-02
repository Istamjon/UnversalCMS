@php
    $order = ['bad' => 0, 'warn' => 1, 'ok' => 2];
    $checks = collect($checks)->sortBy(fn ($c) => $order[$c['state']])->values();
    $issues = $checks->where('state', '!=', 'ok')->count();
@endphp
<x-filament-panels::page>
    <x-filament::section :heading="$issues ? __(':count ta kamchilik', ['count' => $issues]) : __('Kamchilik yo\'q')">
        <table class="cms-table"><tbody>
            @foreach ($checks as $c)
                <tr><th scope="row">{{ __($c['label']) }}@if ($c['state'] !== 'ok')<small>{{ $c['help'] }}</small>@endif</th><td><span class="cms-state cms-state-{{ $c['state'] }}">{{ $c['value'] }}</span></td></tr>
            @endforeach
        </tbody></table>
    </x-filament::section>
    <x-filament::section :heading="__('Versiyalar')">
        <table class="cms-table"><tbody>
            <tr><th scope="row">{{ __('CMS') }}</th><td>{{ config('cms.version') }}</td></tr>
            <tr><th scope="row">{{ __('Laravel') }}</th><td>{{ app()->version() }}</td></tr>
            <tr><th scope="row">{{ __('Baza') }}</th><td>{{ rescue(fn () => \Illuminate\Support\Facades\DB::connection()->getDriverTitle().' '.\Illuminate\Support\Facades\DB::connection()->getServerVersion(), '?', false) }}</td></tr>
        </tbody></table>
    </x-filament::section>
    <x-filament::section :heading="__('Xatoliklar jurnali')" collapsible>
        @if ($log)<pre class="cms-log">{{ $log }}</pre>@else<p class="cms-note">{{ __('Xato yo\'q.') }}</p>@endif
    </x-filament::section>
</x-filament-panels::page>
