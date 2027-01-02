<?php

namespace App\Filament\Support;

use App\Cms\Content\Autosave;
use App\Cms\Content\EntryService;
use App\Cms\Content\Urls;
use App\Cms\Seo\SeoHealth;
use App\Enums\EntryType;
use App\Models\Entry;
use App\Models\EntryTranslation;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Js;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;

trait SavesEntry
{
    /** Saqlanmay qolgan matn bor bo'lsa, uning vaqti. */
    #[Locked]
    public ?string $draftAt = null;

    private function findDraft(): void
    {
        $this->draftAt = ($draft = Autosave::stash(...$this->draftKey())) ? $draft['at']->inSiteTime()->format('d.m.Y H:i') : null;
    }

    /**
     * Yozish paytida brauzer chaqiradi: zaxira nusxa oladi va SEO bahosini qaytaradi.
     * Yozuvning o'zi va nashrdagi sahifa o'zgarmaydi.
     *
     * @return array{saved: ?string, seo: array<string, mixed>}
     */
    #[Renderless]
    public function autosave(bool $store = true): array
    {
        $saved = $store && Autosave::put(...[...$this->draftKey(), $this->data ?? []]);

        return ['saved' => $saved ? now()->inSiteTime()->format('H:i') : null, 'seo' => $this->seoHealth()];
    }

    /** @return array{score: int, items: list<array{ok: bool, text: string}>} */
    public function seoHealth(): array
    {
        $entry = $this->getRecord();

        return app(SeoHealth::class)->check($this->data ?? [], static::getResource()::type(), $this->lang, $entry && $entry->id === Urls::homeId());
    }

    public function restoreDraft(): void
    {
        if ($draft = Autosave::get(...[...$this->draftKey(), true])) {
            $this->form->fill([...$this->form->getRawState(), ...Arr::only($draft['data'], [
                'title', 'slug', 'excerpt', 'blocks', 'seo', 'media_id', 'categories', 'parent_id', 'published_at', 'meta', 'fields',
            ])]);
            Notification::make()->success()->title(__('Matn tiklandi'))->body(__('Saqlashni unutmang.'))->send();
        }
        $this->draftAt = null;
    }

    public function dropDraft(): void
    {
        Autosave::forget(...$this->draftKey());
        $this->draftAt = null;
    }

    public function previewUrl(): string
    {
        return route('preview.draft', array_filter(['type' => static::getResource()::type()->value, 'locale' => $this->lang, 'entry' => $this->getRecord()?->getKey()]));
    }

    /** Tugma avval yozilgan matnni nusxalaydi, keyin o'sha nusxani yangi oynada ochadi. */
    protected function previewAction(): Action
    {
        return Action::make('preview')->label(__('Ko\'rib chiqish'))->color('gray')->icon(Heroicon::OutlinedEye)
            ->alpineClickHandler(fn () => 'cmsEditor.preview($wire, '.Js::from($this->previewUrl()).')')
            ->tooltip(__('Yozilgan holatni ochadi'))->extraAttributes(['class' => 'cms-preview']);
    }

    /** @return array{int, EntryType, ?int, string} */
    private function draftKey(): array
    {
        return [auth()->id(), static::getResource()::type(), $this->getRecord()?->getKey(), $this->lang];
    }

    /** Ekrandagi sarlavha maydonning o'zi, shuning uchun sahifa nomi faqat ekran o'quvchilarga aytiladi. */
    public function getHeader(): ?View
    {
        return view('filament.editor-heading', ['title' => $this->getTitle()]);
    }

    /** Saqlash tugmasi sarlavha qatorida turadi. */
    protected function getFormActions(): array
    {
        return [];
    }

    /** Holatni almashtirib saqlaydi. Forma tekshiruvdan o'tmasa, avvalgi holat qaytadi. */
    protected function withStatus(string $status, Closure $save): void
    {
        $before = $this->data['status'] ?? 'draft';
        $this->data['status'] = $status;
        try {
            $save();
        } catch (ValidationException $e) {
            $this->data['status'] = $before;
            throw $e;
        }
    }

    protected function persist(?Entry $entry, string $locale, array $data): EntryTranslation
    {
        $key = $this->draftKey();
        try {
            $saved = app(EntryService::class)->save(
                auth()->user(), static::getResource()::type(), $entry, $locale,
                Arr::only($data, ['parent_id', 'media_id', 'sort', 'meta', 'categories', 'user_id']),
                Arr::only($data, ['title', 'slug', 'excerpt', 'blocks', 'status', 'published_at', 'seo', 'fields', 'redirect']),
            );
            Autosave::forget(...$key);
            $this->draftAt = null;
            $this->dispatch('cms-saved');

            return $saved;
        } catch (AuthorizationException $e) {
            Notification::make()->danger()->title(__('Saqlab bo\'lmadi'))->body($e->getMessage())->send();
            throw (new Halt)->rollBackDatabaseTransaction();
        }
    }
}
