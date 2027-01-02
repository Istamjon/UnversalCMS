<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\Translated;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    use Translated;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('site')->label(__('Saytni ochish'))->icon(Heroicon::OutlinedGlobeAlt)->color('gray')->url('/', shouldOpenInNewTab: true),
            Action::make('page')->label(__('Yangi sahifa'))->icon(Heroicon::Plus)->color('gray')->url(fn () => PageResource::getUrl('create'))->visible(fn () => PageResource::canCreate()),
            Action::make('post')->label(__('Yangi post'))->icon(Heroicon::Plus)->url(fn () => PostResource::getUrl('create'))->visible(fn () => PostResource::canCreate()),
        ];
    }
}
