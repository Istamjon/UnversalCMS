<?php

namespace App\Filament\Resources\Pages;

use App\Enums\EntryType;
use App\Filament\Support\EntryResource;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class PageResource extends EntryResource
{
    protected static ?string $slug = 'pages';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function type(): EntryType
    {
        return EntryType::Page;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }
}
