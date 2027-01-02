<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Ism harflaridan rasm. Standart provayder ismlarni tashqi saytga yuboradi, bizga bu kerak emas. */
class LocalAvatar implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $letters = collect(explode(' ', trim((string) $record->getAttribute('name'))))->filter()->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#2a7f8e"/><text x="32" y="41" font-family="sans-serif" font-size="26" font-weight="600" fill="#fff" text-anchor="middle">'.e($letters).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
