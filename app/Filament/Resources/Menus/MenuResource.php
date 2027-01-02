<?php

namespace App\Filament\Resources\Menus;

use App\Cms\Menus;
use App\Filament\Support\TranslatedResource;
use App\Models\AuditLog;
use App\Models\Menu;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MenuResource extends Resource
{
    use TranslatedResource;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = Menu::class;

    protected static ?string $slug = 'menus';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static string|UnitEnum|null $navigationGroup = 'Ko\'rinish';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'menyu';

    protected static ?string $pluralModelLabel = 'Menyular';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components(static::fields());
    }

    /** @return list<TextInput|Select> */
    public static function fields(?Menu $menu = null): array
    {
        return [
            TextInput::make('name')->label(__('Nomi'))->required()->maxLength(120)->formatStateUsing(fn () => $menu ? Menus::title($menu) : null),
            Select::make('location')->label(__('Joyi'))->required()->unique(ignoreRecord: true)->selectablePlaceholder(false)
                ->options(fn () => Menus::freeLocations($menu))->default(fn () => array_key_first(Menus::freeLocations())),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('Nomi'))->weight('medium')->state(fn (Menu $r) => Menus::title($r)),
            TextColumn::make('location')->label(__('Joyi'))->badge()->color('gray')->formatStateUsing(fn (string $state) => Menus::locations()[$state] ?? $state),
            TextColumn::make('count')->label(__('Bandlar'))->state(fn (Menu $r) => count($r->items ?? [])),
        ])->recordUrl(fn (Menu $record) => static::getUrl('edit', ['record' => $record]))->recordActions([EditAction::make()->url(fn (Menu $record) => static::getUrl('edit', ['record' => $record])), DeleteAction::make()->after(fn (Menu $record) => AuditLog::record('menu.deleted', $record->name))]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMenus::route('/'), 'edit' => Pages\EditMenu::route('/{record}/edit')];
    }
}
