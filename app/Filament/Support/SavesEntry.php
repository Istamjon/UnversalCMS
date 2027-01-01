<?php

namespace App\Filament\Support;

use App\Cms\Content\EntryService;
use App\Models\Entry;
use App\Models\EntryTranslation;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;

trait SavesEntry
{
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
