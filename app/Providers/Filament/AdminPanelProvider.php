<?php

namespace App\Providers\Filament;

use App\Filament\Livewire\Inbox;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\EditRole;
use App\Filament\Pages\MyProfile;
use App\Filament\Pages\Roles;
use App\Filament\Resources\Forms\FormResource;
use App\Filament\Resources\Forms\Pages\EditForm;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Support\LocalAvatar;
use App\Filament\Support\PanelDefaults;
use App\Filament\Widgets\Overview;
use App\Http\Controllers\LocaleController;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Middleware\SetPanelLocale;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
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
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        PanelDefaults::apply();

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->profile(MyProfile::class, isSimple: false)
            // Sozlama har so'rovda tekshiriladi, shuning uchun yo'l doim ro'yxatda turadi
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()->codeWindow(2)], isRequired: true)
            ->multiFactorAuthenticationRequiredMiddlewareName(RequireTwoFactor::class)
            ->breadcrumbs(false)
            ->defaultAvatarProvider(LocalAvatar::class)
            ->brandName('CMS')
            ->brandLogo(fn () => view('filament.brand'))
            ->favicon('/favicon.svg')
            ->font('Onest', url: '/cms/admin.css?v='.config('cms.version').'-'.@filemtime(public_path('cms/admin.css')), provider: LocalFontProvider::class)
            ->colors([
                'primary' => [
                    50 => '#eef5fe', 100 => '#dbe9fc', 200 => '#bdd6f9', 300 => '#8fbaf4', 400 => '#639eed',
                    500 => '#3e87e5', 600 => '#2a6ac6', 700 => '#2159ad', 800 => '#1b488c', 900 => '#073779', 950 => '#081d54',
                ],
                'gray' => [
                    50 => '#f9fafe', 100 => '#eff3fa', 200 => '#e1e8f3', 300 => '#c5d0e2', 400 => '#8f9dbb',
                    500 => '#63718f', 600 => '#4a5775', 700 => '#33405e', 800 => '#1f2b49', 900 => '#121c38', 950 => '#0a1228',
                ],
                'success' => [
                    50 => '#ecfaf1', 100 => '#d3f3df', 200 => '#abe7c2', 300 => '#6ad08e', 400 => '#45bb72',
                    500 => '#2ba05a', 600 => '#1d7d4f', 700 => '#186440', 800 => '#164f35', 900 => '#12412d', 950 => '#08251a',
                ],
            ])
            ->sidebarWidth('16rem')
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(Width::Full)
            ->globalSearchKeyBindings(['ctrl+k', 'command+k'])
            ->renderHook(PanelsRenderHook::SCRIPTS_AFTER, fn () => new HtmlString('<script>window.cmsLang='.Js::from(PanelDefaults::scriptTexts()).'</script><script src="/cms/admin.js?v='.config('cms.version').'-'.@filemtime(public_path('cms/admin.js')).'"></script>'))
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_AFTER, fn () => auth()->check() ? view('filament.topbar-tools') : '')
            ->renderHook(PanelsRenderHook::PAGE_HEADER_HEADING_BEFORE, fn () => view('filament.back', ['url' => MenuResource::getUrl(), 'label' => __('Menyular')]), EditMenu::class)
            ->renderHook(PanelsRenderHook::PAGE_HEADER_HEADING_BEFORE, fn () => view('filament.back', ['url' => FormResource::getUrl(), 'label' => __('Formalar')]), EditForm::class)
            ->renderHook(PanelsRenderHook::PAGE_HEADER_HEADING_BEFORE, fn () => view('filament.back', ['url' => Roles::getUrl(), 'label' => __('Rollar')]), EditRole::class)
            ->livewireComponents([Inbox::class])
            ->authenticatedRoutes(fn () => Route::post('/locale', LocaleController::class)->name('locale'))
            ->unsavedChangesAlerts()
            ->databaseTransactions()
            ->navigationGroups([
                'Kontent' => NavigationGroup::make(fn () => __('Kontent'))->collapsible(false),
                'Boshqaruv' => NavigationGroup::make(fn () => __('Boshqaruv'))->collapsible(false),
                'Ko\'rinish' => NavigationGroup::make(fn () => __('Ko\'rinish'))->icon(Heroicon::OutlinedPaintBrush)->collapsed(),
                'Lokalizatsiya' => NavigationGroup::make(fn () => __('Lokalizatsiya'))->icon(Heroicon::OutlinedLanguage)->collapsed(),
                'Sozlamalar' => NavigationGroup::make(fn () => __('Sozlamalar'))->icon(Heroicon::OutlinedCog6Tooth)->collapsed(),
                'Tizim' => NavigationGroup::make(fn () => __('Tizim'))->icon(Heroicon::OutlinedServerStack)->collapsed(),
            ])
            ->userMenuItems([
                Action::make('site')->label(fn () => __('Saytni ochish'))->icon(Heroicon::OutlinedGlobeAlt)->url('/', shouldOpenInNewTab: true),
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
                SetPanelLocale::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
