<?php

namespace App\Filament\Pages;

use App\Cms\Access\Roles as Registry;
use App\Cms\Languages;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Attributes\Locked;

/** Bitta rolning nomi, ruxsatlari va tillari. Qoidalar App\Cms\Access\Roles ichida tekshiriladi. @property-read Schema $form */
class EditRole extends Page
{
    protected static ?string $slug = 'roles/{role}';

    protected static bool $shouldRegisterNavigation = false;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    #[Locked]
    public ?string $role = null;

    public static function canAccess(): bool
    {
        return Roles::canAccess();
    }

    public function mount(string $role): void
    {
        $this->role = $role === 'new' ? null : $role;
        $source = Registry::find($this->role ?? request()->query('from'));
        abort_if($this->role !== null && ! $source, 404);
        $mine = $this->reach();
        $this->form->fill([
            'name' => $this->role ? $source['name'] : null,
            // Nusxada o'zida yo'q ruxsatlar olinmaydi
            'abilities' => $this->role ? $source['abilities'] : array_values(array_intersect($source['abilities'] ?? [], $mine)),
            'locales' => $source['locales'] ?? [],
        ]);
    }

    /** O'zimda bor ruxsatlar: faqat shularni berish mumkin. @return list<string> */
    public function reach(): array
    {
        return auth()->user()->abilities();
    }

    public function lockedReason(): ?string
    {
        return $this->role ? Registry::locked(auth()->user(), $this->role) : null;
    }

    public function getTitle(): string
    {
        return $this->role ? Registry::label($this->role) : __('Yangi rol');
    }

    public function getSubheading(): ?string
    {
        return $this->lockedReason();
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('back')->label(__('Hamma rollar'))->color('gray')->url(Roles::getUrl())];
    }

    public function form(Schema $schema): Schema
    {
        $locked = $this->lockedReason() !== null;

        return $schema->statePath('data')->disabled($locked)->components([
            Section::make()->schema([
                TextInput::make('name')->label(__('Nomi'))->required()->maxLength(60)->placeholder(__('Masalan: Kontent menejer'))->autofocus($this->role === null)->extraFieldWrapperAttributes(['class' => 'cms-narrow']),
            ]),
            Section::make(__('Ruxsatlar'))->schema([
                ViewField::make('abilities')->hiddenLabel()->view('filament.role-abilities')->viewData(['reach' => $this->reach(), 'locked' => $locked]),
            ]),
            Section::make(__('Tillar'))->description(__('Belgilanmasa, hammasi ochiq.'))->hidden(Registry::isUnlimited($this->role))->schema([
                CheckboxList::make('locales')->hiddenLabel()->allowHtml()->columns(['default' => 2, 'sm' => 4])
                    ->options(fn () => collect(Languages::options())->mapWithKeys(fn ($name, $code) => [$code => '<span class="cms-flags">'.Languages::mark($code).e($name).'</span>'])->all()),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')
                ->footer($this->lockedReason() ? [] : [Actions::make([Action::make('save')->label(__('Saqlash'))->submit('save')->keyBindings(['mod+s'])])->sticky()]),
        ]);
    }

    public function save(): void
    {
        try {
            $slug = Registry::save(auth()->user(), $this->role, $this->form->getState());
        } catch (AuthorizationException $e) {
            Notification::make()->danger()->title(__('Saqlab bo\'lmadi'))->body($e->getMessage())->send();

            return;
        }
        Notification::make()->success()->title(__('Saqlandi'))->send();
        if ($this->role === null) {
            $this->redirect(static::getUrl(['role' => $slug]));
        } else {
            $this->mount($slug);
        }
    }
}
