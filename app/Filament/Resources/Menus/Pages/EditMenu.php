<?php

namespace App\Filament\Resources\Menus\Pages;

use App\Cms\Languages;
use App\Cms\Menus;
use App\Enums\EntryType;
use App\Filament\Resources\Menus\MenuResource;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Entry;
use App\Models\Menu;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Renderless;

/** Menyu quruvchi. Daraxt brauzerda o'zgaradi (public/cms/admin.js, cmsMenu), server faqat ro'yxat beradi va saqlaydi. */
class EditMenu extends Page
{
    use InteractsWithRecord;

    protected static string $resource = MenuResource::class;

    protected string $view = 'filament.menu';

    private const LIMIT = 50;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->guard();
    }

    private function guard(): void
    {
        abort_unless(MenuResource::canEdit($this->getRecord()), 403);
    }

    public function getTitle(): string
    {
        return Menus::title($this->getRecord());
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rename')->label(__('Nomi va joyi'))->icon(Heroicon::OutlinedPencilSquare)->color('gray')->modalWidth('md')->modalSubmitActionLabel(__('Saqlash'))
                ->schema(fn () => MenuResource::fields($this->getRecord()))
                ->fillForm(fn () => $this->getRecord()->only(['name', 'location']))
                ->action(function (array $data) {
                    $this->guard();
                    $this->getRecord()->update($data);
                    AuditLog::record('menu.updated', $data['name']);
                    Notification::make()->success()->title(__('Saqlandi'))->send();
                }),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['items' => Menus::describe($this->getRecord()->items ?? []), 'languages' => Languages::options(), 'default' => Languages::default()];
    }

    /** Chapdagi ro'yxat. @return list<array<string, mixed>> */
    #[Renderless]
    public function catalog(string $kind, string $search = ''): array
    {
        $this->guard();
        $like = '%'.addcslashes(mb_substr(trim($search), 0, 100), '%_\\').'%';
        if ($kind === 'category') {
            $ids = Category::whereHas('translations', fn ($q) => $q->where('name', 'like', $like))->orderBy('sort')->limit(self::LIMIT)->pluck('id');

            return Menus::describe($ids->map(fn ($id) => ['kind' => 'category', 'category_id' => $id])->all());
        }
        $type = ($type = EntryType::tryFrom($kind))?->enabled() ? $type : EntryType::Page;
        $items = Entry::where('type', $type->value)->whereHas('translations', fn ($q) => $q->where('title', 'like', $like))->latest('updated_at')->limit(self::LIMIT)->pluck('id')
            ->map(fn ($id) => ['kind' => 'entry', 'entry_id' => $id])->all();
        if ($type->hasArchive() && trim($search) === '') {
            array_unshift($items, ['kind' => 'archive', 'archive' => $type->value]);
        }

        return Menus::describe($items);
    }

    /** Yangi havolani qo'shishdan oldin tekshiradi. */
    #[Renderless]
    public function link(string $url): ?string
    {
        $this->guard();

        return Menus::url($url);
    }

    /** @return array{errors: array<string, string>, items?: list<array<string, mixed>>} */
    #[Renderless]
    public function save(array $items): array
    {
        $this->guard();
        [$clean, $errors] = Menus::clean($items);
        if ($errors) {
            Notification::make()->danger()->title(__('Saqlanmadi'))->body(__('Qizil bilan belgilangan bandlarni tuzating.'))->send();

            return ['errors' => $errors];
        }
        /** @var Menu $menu */
        $menu = $this->getRecord();
        $menu->update(['items' => $clean]);
        AuditLog::record('menu.updated', $menu->name);
        Notification::make()->success()->title(__('Saqlandi'))->send();

        return ['errors' => [], 'items' => Menus::describe($clean)];
    }
}
