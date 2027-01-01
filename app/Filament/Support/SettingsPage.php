<?php

namespace App\Filament\Support;

use App\Models\AuditLog;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;

/** Bitta formadan iborat sahifalar asosi. @property-read Schema $form */
abstract class SettingsPage extends Page
{
    /** @var array<string, mixed>|null */
    public ?array $data = [];

    protected static string $ability = 'settings.manage';

    public static function canAccess(): bool
    {
        return auth()->user()?->allows(static::$ability) ?? false;
    }

    abstract protected function load(): array;

    abstract protected function store(array $data): void;

    public function mount(): void
    {
        $this->form->fill($this->load());
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Saqlash')->submit('save')->keyBindings(['mod+s'])])]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->store($this->form->getState());
        AuditLog::record('settings.updated', (string) $this->getTitle());
        $this->form->fill($this->load());
        Notification::make()->success()->title('Saqlandi')->send();
    }
}
