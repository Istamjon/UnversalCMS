<?php

namespace App\Filament\Resources\Posts;

use App\Enums\EntryType;
use App\Filament\Support\EntryResource;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class PostResource extends EntryResource
{
    protected static ?string $slug = 'posts';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    public static function type(): EntryType
    {
        return EntryType::Post;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}
