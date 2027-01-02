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

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'yozuv';

    protected static ?string $pluralModelLabel = 'Amallar jurnali';

    private const ACTIONS = [
        'entry.created' => 'Yozuv yaratildi', 'entry.updated' => 'Yozuv o\'zgardi', 'entry.deleted' => 'Yozuv o\'chirildi', 'entry.restored' => 'Yozuv tiklandi',
        'user.created' => 'Foydalanuvchi yaratildi', 'user.updated' => 'Foydalanuvchi o\'zgardi', 'user.deleted' => 'Foydalanuvchi o\'chirildi',
        'backup.created' => 'Zaxira olindi', 'backup.deleted' => 'Zaxira o\'chirildi', 'backup.downloaded' => 'Zaxira yuklab olindi',
        'theme.installed' => 'Tema o\'rnatildi', 'theme.activated' => 'Tema yoqildi', 'theme.deleted' => 'Tema o\'chirildi',
        'settings.updated' => 'Sozlama o\'zgardi', 'cache.cleared' => 'Kesh tozalandi', 'update.started' => 'Yangilash boshlandi',
    ];

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with('user'))->defaultSort('id', 'desc')->columns([
            TextColumn::make('created_at')->label('Vaqti')->dateTime('d.m.Y H:i:s'),
            TextColumn::make('user.name')->label('Kim')->placeholder('Tizim'),
            TextColumn::make('action')->label('Amal')->badge()
                ->formatStateUsing(fn (string $state) => self::ACTIONS[$state] ?? $state)
                ->color(fn (string $state) => str_ends_with($state, 'deleted') ? 'danger' : 'gray')
                ->searchable(query: fn ($query, string $search) => $query->where(fn ($q) => $q->where('action', 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->orWhereIn('action', array_keys(array_filter(self::ACTIONS, fn ($label) => mb_stripos($label, $search) !== false))))),
            TextColumn::make('subject')->label('Nima')->wrap()->searchable(),
            TextColumn::make('ip')->label('IP')->toggleable(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAuditLogs::route('/')];
    }
}
