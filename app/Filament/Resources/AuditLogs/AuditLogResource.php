<?php

namespace App\Filament\Resources\AuditLogs;

use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AuditLogResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = AuditLog::class;

    protected static ?string $slug = 'audit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Tizim';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'Yozuv';

    protected static ?string $pluralModelLabel = 'Amallar jurnali';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with('user'))->defaultSort('id', 'desc')->columns([
            TextColumn::make('created_at')->label('Vaqti')->dateTime('d.m.Y H:i:s'),
            TextColumn::make('user.name')->label('Kim')->placeholder('Tizim'),
            TextColumn::make('action')->label('Amal')->badge()->color('gray')->searchable(),
            TextColumn::make('subject')->label('Nima')->wrap()->searchable(),
            TextColumn::make('ip')->label('IP')->toggleable(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAuditLogs::route('/')];
    }
}
