<?php

namespace App\Providers\Filament;

use App\Filament\Support\LocalAvatar;
use App\Filament\Widgets\Overview;
use Filament\Actions\Action;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->profile()
            ->defaultAvatarProvider(LocalAvatar::class)
            ->brandName('CMS')
            ->brandLogo(fn () => view('filament.brand'))
            ->favicon('/favicon.svg')
            ->font('Onest', url: '/cms/admin.css?v='.config('cms.version').'-'.@filemtime(public_path('cms/admin.css')), provider: LocalFontProvider::class)
            ->colors([
                'primary' => [
                    50 => '#eff8f9', 100 => '#d9edf0', 200 => '#b5dbe1', 300 => '#82c0ca', 400 => '#479caa',
                    500 => '#2a7f8e', 600 => '#0d535f', 700 => '#0b4650', 800 => '#0a3a43', 900 => '#082f37', 950 => '#051e24',
                ],
                'gray' => [
                    50 => '#f5f8f8', 100 => '#ebf0f1', 200 => '#dbe4e5', 300 => '#bccbce', 400 => '#8fa3a8',
                    500 => '#657b80', 600 => '#4b5f64', 700 => '#35474c', 800 => '#22343a', 900 => '#132328', 950 => '#0b161a',
                ],
            ])
            ->sidebarWidth('16rem')
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(Width::SevenExtraLarge)
            ->globalSearchKeyBindings(['ctrl+k', 'command+k'])
            ->renderHook(PanelsRenderHook::SCRIPTS_AFTER, fn () => new HtmlString('<script src="/cms/admin.js?v='.config('cms.version').'-'.@filemtime(public_path('cms/admin.js')).'"></script>'))
            ->unsavedChangesAlerts()
            ->databaseTransactions()
            ->navigationGroups(['Kontent', 'Sozlamalar', NavigationGroup::make('Tizim')->collapsed()])
            ->userMenuItems([
                Action::make('site')->label('Saytni ochish')->icon(Heroicon::OutlinedGlobeAlt)->url('/', shouldOpenInNewTab: true),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class])
            ->widgets([Overview::class])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
