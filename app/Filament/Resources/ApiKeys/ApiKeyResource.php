<?php

namespace App\Filament\Resources\ApiKeys;

use App\Filament\Support\PanelDefaults;
use App\Filament\Support\TranslatedResource;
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
    use TranslatedResource;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = ApiKey::class;

    protected static ?string $slug = 'api-keys';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = 'Sozlamalar';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'API kaliti';

    protected static ?string $pluralModelLabel = 'API kalitlari';

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('name')->label(__('Nomi'))->weight('medium'),
            TextColumn::make('prefix')->label(__('Kalit'))->formatStateUsing(fn (string $state) => $state.'...')->fontFamily('mono'),
            TextColumn::make('rate_limit')->label(__('Limit, so\'rov/daqiqa')),
            TextColumn::make('last_used_at')->label(__('Oxirgi so\'rov'))->since()->placeholder(__('Yo\'q')),
        ])->recordActions([DeleteAction::make()->modalDescription(__('Kalit darhol ishlamay qoladi, tiklab bo\'lmaydi.'))])
            ->emptyStateDescription(PanelDefaults::emptyText(__('Tashqi sayt kontentni API orqali o\'qishi uchun kerak.')));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageApiKeys::route('/')];
    }
}
