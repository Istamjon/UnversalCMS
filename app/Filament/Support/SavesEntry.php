<?php

namespace App\Filament\Support;

use App\Cms\Content\EntryService;
use App\Models\Entry;
use App\Models\EntryTranslation;
use Closure;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

trait SavesEntry
{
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
        try {
            return app(EntryService::class)->save(
                auth()->user(), static::getResource()::type(), $entry, $locale,
                Arr::only($data, ['parent_id', 'media_id', 'sort', 'meta', 'categories', 'user_id']),
                Arr::only($data, ['title', 'slug', 'excerpt', 'blocks', 'status', 'published_at', 'seo', 'redirect']),
            );
        } catch (AuthorizationException $e) {
            Notification::make()->danger()->title('Saqlab bo\'lmadi')->body($e->getMessage())->send();
            throw (new Halt)->rollBackDatabaseTransaction();
        }
    }
}
