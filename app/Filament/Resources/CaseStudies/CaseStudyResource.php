<?php

namespace App\Filament\Resources\CaseStudies;

use App\Enums\EntryType;
use App\Filament\Support\EntryResource;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

class CaseStudyResource extends EntryResource
{
    protected static ?string $slug = 'cases';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    public static function type(): EntryType
    {
        return EntryType::CaseStudy;
    }

    protected static function metaFields(\Closure $locked): array
    {
        return [
            TextInput::make('meta.client')->label('Mijoz')->maxLength(160)->disabled($locked),
            TextInput::make('meta.industry')->label('Soha')->maxLength(160)->disabled($locked),
            TextInput::make('meta.year')->label('Yil')->numeric()->minValue(1950)->maxValue(2100)->disabled($locked),
            TextInput::make('meta.project_url')->label('Loyiha manzili')->url()->disabled($locked),
        ];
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
