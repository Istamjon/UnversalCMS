<?php

namespace App\Filament\Resources\CaseStudies;

use App\Enums\EntryType;
use App\Filament\Support\EntryResource;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class CaseStudyResource extends EntryResource
{
    protected static ?string $slug = 'case-studies';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    public static function type(): EntryType
    {
        return EntryType::CaseStudy;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCaseStudies::route('/'),
            'create' => Pages\CreateCaseStudy::route('/create'),
            'edit' => Pages\EditCaseStudy::route('/{record}/edit'),
        ];
    }
}
