<?php

namespace App\Filament\Resources\Forms\Pages;

use App\Cms\Forms\FormParts;
use App\Cms\Forms\FormPresenter;
use App\Cms\Forms\FormSchema;
use App\Cms\Forms\FormStyle;
use App\Cms\Forms\TelegramBot;
use App\Cms\Forms\TelegramDelivery;
use App\Cms\Languages;
use App\Cms\Settings;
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
            'form' => $this->form(), 'languages' => Languages::options(), 'default' => Languages::default(), 'types' => $types, 'props' => FormParts::props(), 'canRoute' => $this->canRoute(),
            'bot' => $this->canRoute() && Settings::get('telegram.token'), 'chats' => $this->canRoute() ? (string) Settings::get('telegram.chats') : '',
            'config' => [
                ...$this->state(), 'main' => Languages::default(), 'types' => $types, 'presets' => array_map(fn (array $p) => FormStyle::clean($p), FormStyle::PRESETS),
                'blanks' => collect(FormSchema::TYPES)->mapWithKeys(fn (string $type) => [$type => FormSchema::describe(new Form(['steps' => [['title' => [], 'fields' => [FormSchema::blank($type, $type)]]]]))['steps'][0]['fields'][0]])->all(),
                'limits' => ['steps' => FormSchema::MAX_STEPS, 'fields' => FormSchema::MAX_FIELDS, 'options' => FormSchema::MAX_OPTIONS],
                'hooks' => FormStyle::hooks(), 'parts' => FormParts::parts(),
                'texts' => ['look' => __('Sozlamalar'), 'hollow' => __('Maydonni shu yerga suring yoki ro\'yxatdan bosing'), 'removed' => __('O\'chirildi. Ctrl+Z qaytaradi.'), 'undone' => __('Qaytarildi'), 'redone' => __('Takrorlandi'), 'step' => __(':value-bosqich'), 'option' => __('Variant'), 'sent' => __('Sinov xabari yuborildi.'), 'dim' => __(':value: matn fonda yomon o\'qiladi (:ratio). Kamida 4.5 bo\'lsin.')],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function state(): array
    {
        $state = FormSchema::describe($this->form());
        if (! $this->canRoute()) {
            $state['settings']['recipients'] = '';
            unset($state['settings']['telegram']);
        }

        return $state;
    }

    /** Saqlanmagan holatning saytdagi ko'rinishi. @return array{html: string, fixed: array<string, string>, error: string, errors: object} error: CSS kodidagi xato, errors: elementlar kodidagi */
    #[Renderless]
    public function preview(array $state, string $locale, string $force = ''): array
    {
        $this->guard();
        $site = new Site(in_array($locale, Languages::codes(), true) ? $locale : Languages::default());
        [$clean, $errors] = FormSchema::clean($state);
        $form = new Form(['key' => $this->form()->key, ...$clean]);

        return ['html' => FormPresenter::html($form, $site, preview: true, force: $force)->toHtml(), 'fixed' => FormStyle::corrections($clean['style'], $site), 'error' => $errors['css'] ?? '', 'errors' => (object) array_filter($errors, fn (string $k) => str_starts_with($k, 'part:'), ARRAY_FILTER_USE_KEY)];
    }

    /** Sinov xabari yoki botga yozgan chatlar. Saqlanmagan token va chat ham ishlaydi. @return array{error?: string, sent?: list<string>, chats?: list<array{id: string, name: string}>} */
    #[Renderless]
    public function telegram(array $state, bool $find = false): array
    {
        $this->guard();
        abort_unless($this->canRoute(), 403);
        [$clean, $errors] = FormSchema::clean($state, $this->form());
        if ($error = $errors['token'] ?? $errors['chats'] ?? null) {
            return ['error' => $error];
        }
        $clean['settings']['telegram']['on'] = true;
        $form = new Form(['key' => $this->form()->key, 'name' => $this->form()->name, ...$clean]);
        $token = TelegramBot::decrypt($clean['settings']['telegram']['token'] ?: Settings::get('telegram.token'));
        if ($token === '') {
            return ['error' => __('Bot tokenini yozing.')];
        }
        if ($find) {
            ['chats' => $chats, 'error' => $error] = (new TelegramBot($token))->seen();

            return $error ? ['error' => TelegramBot::explain($error)] : ($chats ? ['chats' => $chats] : ['error' => __('Hali hech kim yozmagan. Botga /start yuboring yoki uni guruhga qo\'shib, qayta bosing.')]);
        }
        if (! $config = TelegramDelivery::config($form)) {
            return ['error' => __('Chat ID yozing.')];
        }
        $text = TelegramDelivery::text(TelegramDelivery::sample($form), $config['template']);
        $sent = [];
        foreach ($config['chats'] as $chat) {
            if ($error = (new TelegramBot($token))->send($chat, $text, 8)['error']) {
                return ['error' => $chat.': '.TelegramBot::explain($error), 'sent' => $sent];
            }
            $sent[] = $chat;
        }

        return ['sent' => $sent];
    }

    /** @return array{errors: array<string, string>, state?: array<string, mixed>} */
    #[Renderless]
    public function save(array $state): array
    {
        $this->guard();
        [$clean, $errors] = FormSchema::clean($state, $this->form());
        if (! $this->canRoute()) {
            $old = $this->form()->settings ?? [];
            $clean['settings'] = [...$clean['settings'], 'recipients' => $old['recipients'] ?? '', 'telegram' => $old['telegram'] ?? []];
            unset($errors['recipients'], $errors['token'], $errors['chats']);
        }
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
