<x-filament-panels::page>
    @if ($current)
        <x-filament::section wire:poll.1s="step">
            <p>Zaxira olinmoqda: {{ $percent }}%. Sahifani yopmang.</p>
            <progress class="cms-progress" aria-label="Zaxira jarayoni" max="100" value="{{ $percent }}"></progress>
            <x-filament::button color="gray" size="sm" wire:click="cancel">Bekor qilish</x-filament::button>
        </x-filament::section>
    @endif
    <x-filament::section>
        @if ($backups)
            <table class="cms-table cms-table-actions"><tbody>
                @foreach ($backups as $b)
                    <tr wire:key="{{ $b['name'] }}"><th scope="row">{{ $b['name'] }}<small>{{ \Illuminate\Support\Carbon::createFromTimestamp($b['time'])->inSiteTime()->format('d.m.Y H:i') }}, {{ \Illuminate\Support\Number::fileSize($b['size'], 1) }}</small></th>
                        <td class="cms-row cms-end"><x-filament::link :href="route('backup.download', $b['name'])">Yuklab olish</x-filament::link>{{ ($this->restoreAction)(['file' => $b['name']]) }}{{ ($this->deleteAction)(['file' => $b['name']]) }}</td></tr>
                @endforeach
            </tbody></table>
        @else
            <p class="cms-empty"><b>Zaxira: hali yo'q</b>Nusxaga baza, fayllar va temalar kiradi.</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
