@php
    $order = ['bad' => 0, 'warn' => 1, 'ok' => 2];
    $checks = collect($checks)->sortBy(fn ($c) => $order[$c['state']])->values();
    $issues = $checks->where('state', '!=', 'ok')->count();
@endphp
<x-filament-panels::page>
    <x-filament::section :heading="$issues ? $issues.' ta kamchilik' : 'Kamchilik yo\'q'">
        <table class="cms-table"><tbody>
            @foreach ($checks as $c)
                <tr><th scope="row">{{ $c['label'] }}@if ($c['state'] !== 'ok')<small>{{ $c['help'] }}</small>@endif</th><td><span class="cms-state cms-state-{{ $c['state'] }}">{{ $c['value'] }}</span></td></tr>
            @endforeach
        </tbody></table>
    </x-filament::section>
    <x-filament::section heading="Versiyalar">
        <table class="cms-table"><tbody>
            <tr><th scope="row">CMS</th><td>{{ config('cms.version') }}</td></tr>
            <tr><th scope="row">Laravel</th><td>{{ app()->version() }}</td></tr>
            <tr><th scope="row">Baza</th><td>{{ rescue(fn () => \Illuminate\Support\Facades\DB::connection()->getDriverTitle().' '.\Illuminate\Support\Facades\DB::connection()->getServerVersion(), '?', false) }}</td></tr>
        </tbody></table>
    </x-filament::section>
    <x-filament::section heading="Xatoliklar jurnali" collapsible>
        @if ($log)<pre class="cms-log">{{ $log }}</pre>@else<p class="cms-note">Xato yo'q.</p>@endif
    </x-filament::section>
</x-filament-panels::page>
