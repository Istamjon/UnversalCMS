<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Support\TranslatedResource;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AuditLogResource extends Resource
{
    use TranslatedResource;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = AuditLog::class;

    protected static ?string $slug = 'audit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Tizim';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'yozuv';

    protected static ?string $pluralModelLabel = 'Amallar jurnali';

    private const ACTIONS = [
        'entry.created' => 'Yozuv yaratildi', 'entry.updated' => 'Yozuv o\'zgardi', 'entry.deleted' => 'Yozuv o\'chirildi', 'entry.restored' => 'Yozuv tiklandi', 'entry.purged' => 'Yozuv butunlay o\'chirildi',
        'user.created' => 'Foydalanuvchi yaratildi', 'user.updated' => 'Foydalanuvchi o\'zgardi', 'user.deleted' => 'Foydalanuvchi o\'chirildi',
        'user.twofactor_on' => 'Ikki bosqichli kirish yoqildi', 'user.twofactor_off' => 'Ikki bosqichli kirish o\'chirildi',
        'role.created' => 'Rol yaratildi', 'role.updated' => 'Rol o\'zgardi', 'role.reset' => 'Rol asliga qaytdi', 'role.deleted' => 'Rol o\'chirildi',
        'form.created' => 'Forma yaratildi', 'form.updated' => 'Forma o\'zgardi', 'form.deleted' => 'Forma o\'chirildi',
        'menu.created' => 'Menyu yaratildi', 'menu.updated' => 'Menyu o\'zgardi', 'menu.deleted' => 'Menyu o\'chirildi',
        'backup.created' => 'Zaxira olindi', 'backup.deleted' => 'Zaxira o\'chirildi', 'backup.downloaded' => 'Zaxira yuklab olindi', 'backup.restored' => 'Baza zaxiradan qaytarildi',
        'theme.installed' => 'Tema o\'rnatildi', 'theme.activated' => 'Tema yoqildi', 'theme.deleted' => 'Tema o\'chirildi',
        'apikey.created' => 'API kalit yaratildi', 'apikey.deleted' => 'API kalit o\'chirildi',
        'language.created' => 'Til qo\'shildi', 'language.updated' => 'Til o\'zgardi', 'language.deleted' => 'Til o\'chirildi', 'language.imported' => 'Til fayldan yuklandi', 'texts.updated' => 'Tema tarjimasi o\'zgardi',
        'redirect.created' => 'Redirect yaratildi', 'redirect.updated' => 'Redirect o\'zgardi', 'redirect.deleted' => 'Redirect o\'chirildi',
        'settings.updated' => 'Sozlama o\'zgardi', 'cache.cleared' => 'Kesh tozalandi', 'update.started' => 'Yangilash boshlandi',
    ];

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with('user'))->defaultSort('id', 'desc')->columns([
            TextColumn::make('created_at')->label(__('Vaqti'))->dateTime('d.m.Y H:i:s'),
            TextColumn::make('user.name')->label(__('Kim'))->placeholder(__('Tizim')),
            TextColumn::make('action')->label(__('Amal'))->badge()
                ->formatStateUsing(fn (string $state) => __(self::ACTIONS[$state] ?? $state))
                ->color(fn (string $state) => str_ends_with($state, 'deleted') ? 'danger' : 'gray')
                ->searchable(query: fn ($query, string $search) => $query->where(fn ($q) => $q->where('action', 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->orWhereIn('action', array_keys(array_filter(self::ACTIONS, fn ($label) => mb_stripos(__($label), $search) !== false))))),
            TextColumn::make('subject')->label(__('Nima'))->wrap()->searchable(),
            TextColumn::make('ip')->label(__('IP'))->toggleable(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAuditLogs::route('/')];
    }
}
