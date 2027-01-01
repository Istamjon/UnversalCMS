<?php

namespace App\Filament\Resources\ApiKeys;

use App\Models\ApiKey;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ApiKeyResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = ApiKey::class;

    protected static ?string $slug = 'api-keys';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = 'Sozlamalar';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'API kaliti';

    protected static ?string $pluralModelLabel = 'API kalitlari';

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('name')->label('Nomi')->weight('medium'),
            TextColumn::make('prefix')->label('Kalit')->formatStateUsing(fn (string $state) => $state.'...')->fontFamily('mono'),
            TextColumn::make('rate_limit')->label('Daqiqasiga so\'rov'),
            TextColumn::make('last_used_at')->label('Oxirgi ishlatilgan')->since()->placeholder('Hali yo\'q'),
        ])->recordActions([DeleteAction::make()->label('Bekor qilish')->modalDescription('Shu kalit bilan ishlayotgan sayt kontent ololmay qoladi.')])
            ->emptyStateDescription('Next.js yoki React sayt kontentni o\'qishi uchun kalit yarating.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageApiKeys::route('/')];
    }
}
