<?php

namespace App\Filament\Widgets;

use App\Cms\Languages;
use App\Cms\Panel\Desk;
use App\Cms\Panel\Preferences;
use Filament\Widgets\Widget;

class Overview extends Widget
{
    protected string $view = 'filament.overview';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    public function hideSetup(): void
    {
        Preferences::put(auth()->user(), ['setup_hidden' => true]);
    }

    protected function getViewData(): array
    {
        $desk = new Desk(auth()->user());

        return ['queues' => $desk->queues(), 'recent' => $desk->recent(), 'published' => $desk->published(), 'health' => $desk->health(), 'setup' => $desk->setup(), 'languages' => Languages::options()];
    }
}
