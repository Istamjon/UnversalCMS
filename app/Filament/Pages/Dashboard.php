<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Posts\PostResource;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    protected function getHeaderActions(): array
    {
        return [
            Action::make('site')->label('Saytni ochish')->icon(Heroicon::OutlinedGlobeAlt)->color('gray')->url('/', shouldOpenInNewTab: true),
            Action::make('page')->label('Yangi sahifa')->icon(Heroicon::Plus)->color('gray')->url(fn () => PageResource::getUrl('create'))->visible(fn () => PageResource::canCreate()),
            Action::make('post')->label('Yangi post')->icon(Heroicon::Plus)->url(fn () => PostResource::getUrl('create'))->visible(fn () => PostResource::canCreate()),
        ];
    }
}
