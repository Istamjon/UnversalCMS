<?php

namespace App\Policies;

use App\Cms\Languages;
use App\Enums\Status;
use App\Models\Entry;
use App\Models\User;

class EntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->allows('content.view');
    }

    public function view(User $user, Entry $entry): bool
    {
        return $user->allows('content.view', $entry->type);
    }

    public function create(User $user): bool
    {
        return $user->allows('content.edit') || $user->allows('content.own');
    }

    public function update(User $user, Entry $entry): bool
    {
        return $user->allows('content.edit', $entry->type) || $user->allows('seo.edit', $entry->type)
            || ($user->allows('content.own', $entry->type) && $entry->user_id === $user->id);
    }

    public function delete(User $user, Entry $entry): bool
    {
        return $this->coversLocales($user, $entry) && ($user->allows('content.delete', $entry->type)
            || ($user->allows('content.own', $entry->type) && $entry->user_id === $user->id && ! $entry->translations->contains('status', Status::Published)));
    }

    /** O'chirish va tiklash hamma tilga birdan ta'sir qiladi: bitta tilga cheklangan xodim boshqalarnikini o'chira olmasin. */
    private function coversLocales(User $user, Entry $entry): bool
    {
        $known = array_intersect($entry->translations->pluck('locale')->all(), Languages::all()->pluck('code')->all());

        return array_filter($known, fn (string $locale) => ! $user->canUseLocale($locale)) === [];
    }

    public function restore(User $user, Entry $entry): bool
    {
        return $this->coversLocales($user, $entry) && $user->allows('content.delete', $entry->type);
    }

    public function forceDelete(User $user, Entry $entry): bool
    {
        return $this->coversLocales($user, $entry) && $user->allows('content.delete', $entry->type);
    }

    public function deleteAny(User $user): bool
    {
        return $user->allows('content.delete');
    }

    public function restoreAny(User $user): bool
    {
        return $user->allows('content.delete');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->allows('content.delete');
    }
}
