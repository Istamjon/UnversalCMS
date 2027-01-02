<?php

namespace App\Filament\Resources\Forms\Pages;

use App\Cms\Forms\FormPresenter;
use App\Cms\Forms\FormSchema;
use App\Cms\Forms\FormStyle;
use App\Cms\Languages;
use App\Cms\Theme\Site;
use App\Filament\Resources\Forms\FormResource;
use App\Models\AuditLog;
use App\Models\Form;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Renderless;

/** Forma quruvchi. Tuzilish brauzerda o'zgaradi (public/cms/form-builder.js), server saqlaydi va ko'rinishini chizib beradi. */
class EditForm extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FormResource::class;

    protected string $view = 'filament.form-builder';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->guard();
    }

    private function guard(): void
    {
        abort_unless(FormResource::canEdit($this->getRecord()), 403);
    }

    /** Arizalarni ko'ra olmaydigan odam ularni o'z emailiga burib yubora olmasin. */
    private function canRoute(): bool
    {
        return auth()->user()->allows('submissions.manage');
    }

    private function form(): Form
    {
        /** @var Form $form */
        $form = $this->getRecord();

        return $form;
    }

    public function getTitle(): string
    {
        return $this->form()->name;
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rename')->label(__('Nomi'))->icon(Heroicon::OutlinedPencilSquare)->color('gray')->modalWidth('md')->modalHeading(__('Forma nomi'))->modalSubmitActionLabel(__('Saqlash'))
                ->schema([FormResource::nameField()])->fillForm(fn () => $this->form()->only('name'))
                ->action(function (array $data) {
                    $this->guard();
                    $this->form()->update(['name' => $data['name']]);
                    AuditLog::record('form.updated', $data['name']);
                    Notification::make()->success()->title(__('Saqlandi'))->send();
                }),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $types = FormSchema::types();

        return [
            'form' => $this->form(), 'languages' => Languages::options(), 'default' => Languages::default(), 'types' => $types, 'canRoute' => $this->canRoute(),
            'config' => [
                ...$this->state(), 'main' => Languages::default(), 'types' => $types, 'presets' => array_map(fn (array $p) => FormStyle::clean($p), FormStyle::PRESETS),
                'blanks' => collect(FormSchema::TYPES)->mapWithKeys(fn (string $type) => [$type => FormSchema::describe(new Form(['steps' => [['title' => [], 'fields' => [FormSchema::blank($type, $type)]]]]))['steps'][0]['fields'][0]])->all(),
                'limits' => ['steps' => FormSchema::MAX_STEPS, 'fields' => FormSchema::MAX_FIELDS, 'options' => FormSchema::MAX_OPTIONS],
                'texts' => ['step' => __(':value-bosqich'), 'option' => __('Variant')],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function state(): array
    {
        $state = FormSchema::describe($this->form());
        if (! $this->canRoute()) {
            $state['settings']['recipients'] = '';
        }

        return $state;
    }

    /** Saqlanmagan holatning saytdagi ko'rinishi. @return array{html: string, fixed: array<string, string>} */
    #[Renderless]
    public function preview(array $state, string $locale): array
    {
        $this->guard();
        $site = new Site(in_array($locale, Languages::codes(), true) ? $locale : Languages::default());
        [$clean] = FormSchema::clean($state);
        $form = new Form(['key' => $this->form()->key, ...$clean]);

        return ['html' => FormPresenter::html($form, $site, preview: true)->toHtml(), 'fixed' => FormStyle::corrections($clean['style'], $site)];
    }

    /** @return array{errors: array<string, string>, state?: array<string, mixed>} */
    #[Renderless]
    public function save(array $state): array
    {
        $this->guard();
        if (! $this->canRoute()) {
            $state['settings']['recipients'] = $this->form()->settings['recipients'] ?? '';
        }
        [$clean, $errors] = FormSchema::clean($state);
        if ($errors) {
            Notification::make()->danger()->title(__('Saqlanmadi'))->body(__('Qizil bilan belgilangan joylarni tuzating.'))->send();

            return ['errors' => $errors];
        }
        $this->form()->update($clean);
        AuditLog::record('form.updated', $this->form()->name);
        Notification::make()->success()->title(__('Saqlandi'))->send();

        return ['errors' => [], 'state' => $this->state()];
    }
}
