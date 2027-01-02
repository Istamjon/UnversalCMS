<?php

namespace App\Filament\Resources\Menus;

use App\Cms\Languages;
use App\Cms\Theme\ThemeManager;
use App\Enums\EntryType;
use App\Filament\Support\TranslatedResource;
use App\Models\Entry;
use App\Models\Menu;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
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

    protected static string|UnitEnum|null $navigationGroup = 'Kontent';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'menyu';

    protected static ?string $pluralModelLabel = 'Menyular';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label(__('Nomi'))->required()->maxLength(120),
            Select::make('location')->label(__('Joyi'))->required()->unique(ignoreRecord: true)->options(fn () => static::locations()),
            static::items(1),
        ]);
    }

    /** @return array<string, string> */
    private static function locations(): array
    {
        $themes = app(ThemeManager::class);

        return array_map(fn ($name) => __((string) $name), $themes->manifest($themes->active())['menus'] ?? ['header' => 'Yuqori menyu', 'footer' => 'Pastki menyu']);
    }

    private static function items(int $depth): Repeater
    {
        return Repeater::make($depth === 1 ? 'items' : 'children')->label($depth === 1 ? __('Bandlar') : __('Ichki bandlar'))->addActionLabel($depth === 1 ? __('Band qo\'shish') : __('Ichki band qo\'shish'))
            ->collapsed(fn (string $operation) => $operation === 'edit')->reorderableWithButtons()->cloneable()->defaultItems(0)->columns(2)
            ->itemLabel(fn (array $state) => ($state['label'][Languages::default()] ?? '') ?: match ($state['kind'] ?? 'entry') {
                'archive' => EntryType::tryFrom($state['archive'] ?? '')?->plural() ?? __('Yangi band'),
                'url' => ($state['url'] ?? '') ?: __('Yangi band'),
                default => Entry::find($state['entry_id'] ?? null)?->label() ?? __('Yangi band'),
            })
            ->schema([
                Select::make('kind')->label(__('Turi'))->options(['entry' => __('Sahifa yoki yozuv'), 'archive' => __('Bo\'lim'), 'url' => __('Havola')])->default('entry')->live()->required()->selectablePlaceholder(false),
                Select::make('entry_id')->label(__('Sahifa'))->searchable()->visible(fn (Get $get) => $get('kind') === 'entry')->required()
                    ->options(fn () => Entry::with('translations')->where('type', 'page')->limit(200)->get()->mapWithKeys(fn ($e) => [$e->id => $e->label()]))
                    ->getSearchResultsUsing(fn (string $search) => Entry::with('translations')->whereHas('translations', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))->limit(30)->get()->mapWithKeys(fn ($e) => [$e->id => $e->type->label().': '.$e->label()]))
                    ->getOptionLabelUsing(fn ($value) => Entry::find($value)?->label()),
                Select::make('archive')->label(__('Bo\'lim'))->visible(fn (Get $get) => $get('kind') === 'archive')->required()->options(['post' => __('Postlar')])->default('post')->selectablePlaceholder(false),
                TextInput::make('url')->label(__('Havola'))->visible(fn (Get $get) => $get('kind') === 'url')->required()->maxLength(500),
                Fieldset::make(__('Matni'))->columnSpanFull()->columns(3)->schema(collect(Languages::options())->map(fn ($name, $code) => TextInput::make('label.'.$code)->label(Languages::mark($code))->validationAttribute($name)->maxLength(120)->placeholder(__('Sahifa nomi')))->values()->all()),
                Toggle::make('new_tab')->label(__('Yangi oynada ochilsin'))->columnSpanFull(),
                ...($depth === 1 ? [static::items(2)->columnSpanFull()] : []),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('Nomi'))->weight('medium'),
            TextColumn::make('location')->label(__('Joyi'))->badge()->color('gray')->formatStateUsing(fn (string $state) => static::locations()[$state] ?? $state),
            TextColumn::make('count')->label(__('Bandlar'))->state(fn (Menu $r) => count($r->items ?? [])),
        ])->recordActions([EditAction::make()->slideOver()->modalWidth('3xl'), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMenus::route('/')];
    }
}
