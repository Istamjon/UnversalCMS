<?php

namespace App\Filament\Livewire;

use App\Cms\Panel\Notices;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Header'dagi bildirishnomalar. */
class Inbox extends Component
{
    public function open(string $id): void
    {
        $items = Notices::for(auth()->user());
        $item = collect($items)->firstWhere('id', $id);
        if ($item) {
            Notices::markRead(auth()->user(), $items, $id);
            $this->redirect($item['url']);
        }
    }

    public function readAll(): void
    {
        Notices::markRead(auth()->user(), Notices::for(auth()->user()));
    }

    public function render(): View
    {
        $items = auth()->user() ? Notices::for(auth()->user()) : [];

        return view('filament.inbox', ['items' => array_slice($items, 0, 30), 'unread' => count(array_filter($items, fn ($n) => $n['unread']))]);
    }
}
