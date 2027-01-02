<?php

namespace App\Filament\Resources\Users;

use App\Cms\Languages;
use App\Enums\Role;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class UserResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = User::class;

    protected static ?string $slug = 'users';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Boshqaruv';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'foydalanuvchi';

    protected static ?string $pluralModelLabel = 'Foydalanuvchilar';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Ism')->required()->maxLength(120),
            TextInput::make('email')->label('Email')->email()->required()->maxLength(190)->unique(ignoreRecord: true),
            TextInput::make('password')->label('Parol')->password()->revealable()->minLength(10)->maxLength(190)->autocomplete('new-password')
                ->required(fn (string $operation) => $operation === 'create')->dehydrated(fn (?string $state) => filled($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? 'Bo\'sh bo\'lsa, o\'zgarmaydi' : 'Kamida 10 ta belgi'),
            Select::make('role')->label('Rol')->required()->selectablePlaceholder(false)->default('author')->in(fn () => array_keys(static::roles()))
                ->options(fn () => static::roles())->disabled(fn (?User $record) => $record?->is(auth()->user()) ?? false),
            Select::make('locales')->label('Ruxsat etilgan tillar')->multiple()->allowHtml()->options(fn () => Languages::markOptions())->helperText('Bo\'sh bo\'lsa, hammasi. Administratorga ta\'sir qilmaydi.'),
            Toggle::make('is_active')->label('Faol')->default(true)->inline(false)->disabled(fn (?User $record) => $record?->is(auth()->user()) ?? false),
        ]);
    }

    /** Administrator bosh administrator tayinlay olmaydi. @return array<string, string> */
    public static function roles(): array
    {
        $roles = Role::options();
        if (auth()->user()->role !== Role::SuperAdmin) {
            unset($roles[Role::SuperAdmin->value]);
        }

        return $roles;
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Ism')->searchable()->weight('medium'),
            TextColumn::make('email')->label('Email')->searchable(),
            TextColumn::make('role')->label('Rol')->badge()->formatStateUsing(fn (Role $state) => $state->label()),
            TextColumn::make('locales')->label('Tillar')->html()->state(fn (User $r) => $r->locales ? Languages::marks($r->locales) : 'Hammasi')->color('gray'),
            IconColumn::make('is_active')->label('Faol')->boolean(),
        ])->filters([SelectFilter::make('role')->label('Rol')->options(Role::options())])
            ->recordActions([EditAction::make(), DeleteAction::make()->modalDescription('Kontenti qoladi, muallifi ko\'rsatilmaydi. Tiklab bo\'lmaydi.')]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageUsers::route('/')];
    }
}
