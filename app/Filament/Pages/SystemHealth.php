<?php

namespace App\Filament\Pages;

use App\Cms\Languages;
use App\Cms\PageCache;
use App\Cms\Seo\RedirectService;
use App\Cms\Settings;
use App\Cms\System\Health;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

class SystemHealth extends Page
{
    protected static ?string $slug = 'health';

    protected static ?string $title = 'Hosting salomatligi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Tizim';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.health';

    public static function canAccess(): bool
    {
        return auth()->user()?->allows('settings.manage') ?? false;
    }

    protected function getViewData(): array
    {
        $health = app(Health::class);

        return ['checks' => $health->checks(), 'log' => $health->logTail()];
    }

    protected function getHeaderActions(): array
    {
        $done = function (string $what) {
            AuditLog::record('cache.cleared', $what);
            Notification::make()->success()->title($what.' tozalandi')->send();
        };

        return [
            ActionGroup::make([
                Action::make('pages')->label('Sahifalar keshi')->action(fn () => [PageCache::flush(), $done('Sahifalar keshi')]),
                Action::make('views')->label('Shablonlar keshi')->action(fn () => [Artisan::call('view:clear'), $done('Shablonlar keshi')]),
                Action::make('settings')->label('Sozlamalar keshi')->action(fn () => [Settings::flush(), Languages::flush(), RedirectService::flush(), $done('Sozlamalar keshi')]),
                Action::make('all')->label('Hammasi')->action(fn () => [Cache::flush(), Artisan::call('view:clear'), $done('Barcha kesh')]),
            ])->label('Keshni tozalash')->icon(Heroicon::OutlinedTrash)->button(),
        ];
    }
}
