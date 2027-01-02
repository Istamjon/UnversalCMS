<x-filament-panels::page>
    @if ($current)
        <x-filament::section wire:poll.1s="step">
            <p>{{ __('Zaxira olinmoqda: :value%. Sahifani yopmang.', ['value' => $percent]) }}</p>
            <progress class="cms-progress" aria-label="{{ __('Zaxira jarayoni') }}" max="100" value="{{ $percent }}"></progress>
            <x-filament::button color="gray" size="sm" wire:click="cancel">{{ __('Bekor qilish') }}</x-filament::button>
        </x-filament::section>
    @endif
    <p class="cms-note">@if ($every){{ __('Avtomatik: :every. Keyingisi :date dan keyin.', ['every' => mb_strtolower($every), 'date' => $next->inSiteTime()->format('d.m.Y H:i')]) }}@else{{ __('Avtomatik zaxira o\'chiq. Uni "Jadval" tugmasidan yoqing.') }}@endif
        @if ($failed)<br><strong>{{ __('Avtomatik zaxira olinmadi') }}:</strong> {{ $failed['message'] }}@endif</p>
    <x-filament::section>
        @if ($backups)
            <table class="cms-table cms-table-actions"><tbody>
                @foreach ($backups as $b)
                    <tr wire:key="{{ $b['name'] }}"><th scope="row">{{ $b['name'] }}<small>{{ \Illuminate\Support\Carbon::createFromTimestamp($b['time'])->inSiteTime()->format('d.m.Y H:i') }}, {{ \Illuminate\Support\Number::fileSize($b['size'], 1) }}</small></th>
                        <td class="cms-row cms-end"><x-filament::link icon="heroicon-m-arrow-down-tray" :href="route('backup.download', $b['name'])">{{ __('Yuklab olish') }}</x-filament::link>{{ ($this->restoreAction)(['file' => $b['name']]) }}{{ ($this->deleteAction)(['file' => $b['name']]) }}</td></tr>
                @endforeach
            </tbody></table>
        @else
            <p class="cms-empty"><b>{{ __('Zaxira nusxa hali yo\'q') }}</b>{{ __('Nusxaga baza, fayllar va temalar kiradi.') }}</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
