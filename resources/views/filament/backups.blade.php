<x-filament-panels::page>
    @if ($current)
        <x-filament::section wire:poll.1s="step">
            <p>Zaxira olinmoqda, sahifani yopmang: {{ $percent }}%</p>
            <progress class="cms-progress" max="100" value="{{ $percent }}"></progress>
            <x-filament::button color="gray" size="sm" wire:click="cancel">Bekor qilish</x-filament::button>
        </x-filament::section>
    @endif
    <x-filament::section>
        @if ($backups)
            <table class="cms-table"><tbody>
                @foreach ($backups as $b)
                    <tr wire:key="{{ $b['name'] }}"><th scope="row">{{ $b['name'] }}<small>{{ \Illuminate\Support\Carbon::createFromTimestamp($b['time'])->inSiteTime()->format('d.m.Y H:i') }}, {{ \Illuminate\Support\Number::fileSize($b['size'], 1) }}</small></th>
                        <td class="cms-row cms-end"><x-filament::link :href="route('backup.download', $b['name'])">Yuklab olish</x-filament::link>{{ ($this->restoreAction)(['file' => $b['name']]) }}{{ ($this->deleteAction)(['file' => $b['name']]) }}</td></tr>
                @endforeach
            </tbody></table>
        @else
            <p>Zaxira nusxalar hali yo'q. Nusxada baza, yuklangan fayllar va o'rnatilgan temalar bo'ladi.</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
