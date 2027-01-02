<?php

namespace App\Filament\Pages;

use App\Cms\Access\Roles as Registry;
use App\Filament\Support\Translated;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use UnitEnum;

/** Rollar ro'yxati: kimga nima ochiq, nechta foydalanuvchi bor. */
class Roles extends Page
{
    use Translated;

    protected static ?string $slug = 'roles';

    protected static ?string $title = 'Rollar';

    /** Belgisiz: menyuda Foydalanuvchilar ostidagi ichki band bo'lib ko'rinadi. */
    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|UnitEnum|null $navigationGroup = 'Boshqaruv';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.roles';

    public static function canAccess(): bool
    {
        return auth()->user()?->allows('users.manage') ?? false;
    }

    /** @return string|array<string> */
    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return [static::getRouteName(), EditRole::getRouteName()];
    }

    protected function getViewData(): array
    {
        return ['roles' => Registry::all(), 'counts' => User::selectRaw('role, count(*) as total')->groupBy('role')->toBase()->pluck('total', 'role')];
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('create')->label(__('Yangi rol'))->icon(Heroicon::Plus)->url(EditRole::getUrl(['role' => 'new']))];
    }

    public function removeAction(): Action
    {
        $builtin = fn (array $arguments) => Registry::find($arguments['role'] ?? null)['builtin'] ?? false;

        return Action::make('remove')->link()->color('danger')->size('sm')->requiresConfirmation()
            ->label(fn (array $arguments) => $builtin($arguments) ? __('Asliga qaytarish') : __('O\'chirish'))
            ->icon(fn (array $arguments) => $builtin($arguments) ? Heroicon::ArrowUturnLeft : Heroicon::Trash)
            ->modalHeading(fn (array $arguments) => Registry::label($arguments['role'] ?? null))
            ->modalDescription(fn (array $arguments) => $builtin($arguments) ? __('Nomi va ruxsatlari dastlabki holatga qaytadi.') : __('Tiklab bo\'lmaydi.'))
            ->action(function (array $arguments) {
                try {
                    Registry::remove(auth()->user(), (string) ($arguments['role'] ?? ''));
                    Notification::make()->success()->title(__('Bajarildi'))->send();
                } catch (AuthorizationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }
}
