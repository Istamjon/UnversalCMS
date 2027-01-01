<x-filament-panels::page>
    <x-filament::section>
        <table class="cms-table"><tbody>
            @foreach ($checks as $c)
                <tr><th scope="row">{{ $c['label'] }}@if ($c['state'] !== 'ok')<small>{{ $c['help'] }}</small>@endif</th><td><span class="cms-state cms-state-{{ $c['state'] }}">{{ $c['value'] }}</span></td></tr>
            @endforeach
            <tr><th scope="row">CMS versiyasi</th><td>{{ config('cms.version') }}</td></tr>
            <tr><th scope="row">Laravel</th><td>{{ app()->version() }}</td></tr>
            <tr><th scope="row">Baza</th><td>{{ rescue(fn () => \Illuminate\Support\Facades\DB::connection()->getDriverTitle().' '.\Illuminate\Support\Facades\DB::connection()->getServerVersion(), '?', false) }}</td></tr>
        </tbody></table>
    </x-filament::section>
    <x-filament::section heading="Xatoliklar jurnali" collapsible>
        @if ($log)<pre class="cms-log">{{ $log }}</pre>@else<p>Jurnal bo'sh.</p>@endif
    </x-filament::section>
</x-filament-panels::page>
