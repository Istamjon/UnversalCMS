<?php

namespace App\Filament\Resources\Jobs;

use App\Enums\EntryType;
use App\Filament\Support\EntryResource;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class JobResource extends EntryResource
{
    protected static ?string $slug = 'jobs';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    public static function type(): EntryType
    {
        return EntryType::Job;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJobs::route('/'),
            'create' => Pages\CreateJob::route('/create'),
            'edit' => Pages\EditJob::route('/{record}/edit'),
        ];
    }
}
