<?php

namespace App\Filament\Resources\Users;

use App\Cms\Access\Roles;
use App\Cms\Languages;
use App\Filament\Support\TranslatedResource;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class UserResource extends Resource
{
    use TranslatedResource;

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
            TextInput::make('name')->label(__('Ism'))->required()->maxLength(120),
            TextInput::make('email')->label(__('Email'))->email()->required()->maxLength(190)->unique(ignoreRecord: true),
            TextInput::make('password')->label(__('Parol'))->password()->revealable()->minLength(10)->maxLength(190)->autocomplete('new-password')
                ->required(fn (string $operation) => $operation === 'create')->dehydrated(fn (?string $state) => filled($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? __('Bo\'sh bo\'lsa, o\'zgarmaydi') : __('Kamida 10 ta belgi')),
            Select::make('role')->label(__('Rol'))->required()->selectablePlaceholder(false)->default('author')->in(fn (?User $record) => array_keys(static::roles($record)))
                ->options(fn (?User $record) => static::roles($record))->disabled(fn (?User $record) => $record?->is(auth()->user()) ?? false),
            Select::make('locales')->label(__('Ruxsat etilgan tillar'))->multiple()->allowHtml()->options(fn () => Languages::markOptions())
                ->disabled(fn (?User $record) => $record?->is(auth()->user()) ?? false)
                ->rule(fn (Get $get) => function (string $attribute, mixed $value, Closure $fail) use ($get) {
                    Roles::canGrant(auth()->user(), $get('role'), (array) $value) || $fail(__('Bu rol bilan o\'zingizda yo\'q tilni bera olmaysiz. Tillarni tanlang.'));
                })->helperText(__('Bo\'sh bo\'lsa, hammasi. Administratorga ta\'sir qilmaydi.')),
            Toggle::make('is_active')->label(__('Faol'))->default(true)->inline(false)->disabled(fn (?User $record) => $record?->is(auth()->user()) ?? false),
        ]);
    }

    /** Faqat o'zidagi ruxsatlardan oshmaydigan rollar. Til cheklovi alohida tekshiriladi. @return array<string, string> */
    public static function roles(?User $record = null): array
    {
        $actor = auth()->user();
        $all = array_column(Languages::all()->all(), 'code');

        return array_filter(Roles::options(), fn (string $name, string $slug) => $slug === $record?->role
            || Roles::canGrant($actor, $slug, Roles::localesOf($actor->role, $actor->locales ?? $all)), ARRAY_FILTER_USE_BOTH);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('Ism'))->searchable()->weight('medium'),
            TextColumn::make('email')->label(__('Email'))->searchable(),
            TextColumn::make('role')->label(__('Rol'))->badge()->formatStateUsing(fn (string $state) => Roles::label($state)),
            TextColumn::make('locales')->label(__('Tillar'))->html()->state(fn (User $r) => count($open = Roles::localesOf($r->role, $r->locales ?? [])) < Languages::all()->count() ? Languages::marks($open) : __('Hammasi'))->color('gray'),
            IconColumn::make('two_factor')->label(__('Ikki bosqichli'))->boolean()->state(fn (User $r) => $r->hasTwoFactor())->falseColor('gray')->falseIcon(Heroicon::OutlinedMinusCircle),
            IconColumn::make('is_active')->label(__('Faol'))->boolean(),
        ])->filters([SelectFilter::make('role')->label(__('Rol'))->options(fn () => Roles::options())])
            ->recordActions([EditAction::make(),
                Action::make('resetTwoFactor')->label(__('Kodni bekor qilish'))->icon(Heroicon::OutlinedLockOpen)->color('gray')->requiresConfirmation()
                    ->modalHeading(__('Ikki bosqichli kirish bekor qilinsinmi?'))->modalDescription(__('Telefoni yo\'qolgan xodim uchun. Keyingi kirishda parolning o\'zi yetadi, kodni profilida qayta yoqadi.'))
                    ->visible(fn (User $record) => static::canResetTwoFactor($record))->action(fn (User $record) => $record->resetTwoFactor())->successNotificationTitle(__('Bekor qilindi')),
                DeleteAction::make()->modalDescription(__('Kontenti qoladi, muallifi ko\'rsatilmaydi. Tiklab bo\'lmaydi.'))]);
    }

    /** O'zidan kuchliroq xodimning himoyasini hech kim ocholmaydi (UserPolicy). */
    public static function canResetTwoFactor(User $record): bool
    {
        return $record->hasTwoFactor() && ! $record->is(auth()->user()) && static::canEdit($record);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageUsers::route('/')];
    }
}
