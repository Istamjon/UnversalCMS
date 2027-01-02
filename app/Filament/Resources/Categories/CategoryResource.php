<?php

namespace App\Filament\Resources\Categories;

use App\Cms\Content\EntryService;
use App\Cms\Languages;
use App\Cms\Menus;
use App\Cms\PageCache;
use App\Filament\Support\TranslatedResource;
use App\Models\Category;
use App\Models\CategoryTranslation;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CategoryResource extends Resource
{
    use TranslatedResource;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = Category::class;

    protected static ?string $slug = 'categories';

    /** Belgisiz: menyuda Postlar ostidagi ichki band bo'lib ko'rinadi. */
    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|UnitEnum|null $navigationGroup = 'Kontent';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'kategoriya';

    protected static ?string $pluralModelLabel = 'Kategoriyalar';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            ...collect(Languages::options())->map(fn ($name, $code) => Fieldset::make(Languages::mark($code))->schema([
                TextInput::make("t.{$code}.name")->label(__('Nomi'))->maxLength(160)->required($code === Languages::default()),
                TextInput::make("t.{$code}.slug")->label(__('Slug'))->maxLength(160)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->helperText(__('Bo\'sh bo\'lsa, nomidan olinadi')),
            ]))->values()->all(),
            TextInput::make('sort')->label(__('Tartib'))->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with('translations')->withCount('entries'))->defaultSort('sort')->reorderable('sort')
            ->columns([
                TextColumn::make('name')->label(__('Nomi'))->state(fn (Category $r) => $r->label()),
                TextColumn::make('langs')->label(__('Tillar'))->html()->state(fn (Category $r) => Languages::marks($r->translations->pluck('locale'))),
                TextColumn::make('entries_count')->label(__('Postlar')),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, Category $record) => [...$data, 't' => $record->translations->keyBy('locale')->map->only(['name', 'slug'])->all()])
                    ->using(fn (Category $record, array $data) => static::persist($record, $data)),
                DeleteAction::make()->modalDescription(fn (Category $record) => Menus::warning($record, __('Tiklab bo\'lmaydi.'))),
            ]);
    }

    public static function persist(Category $category, array $data): Category
    {
        $category->sort = (int) ($data['sort'] ?? 0);
        $category->save();
        foreach ($data['t'] ?? [] as $locale => $row) {
            if (trim((string) ($row['name'] ?? '')) === '') {
                $category->translations()->where('locale', $locale)->delete();

                continue;
            }
            $base = EntryService::slugify(($row['slug'] ?? '') ?: $row['name']) ?: 'kategoriya';
            $slug = $base;
            for ($i = 2; CategoryTranslation::where(['locale' => $locale, 'slug' => $slug])->where('category_id', '!=', $category->id)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $category->translations()->updateOrCreate(['locale' => $locale], ['name' => $row['name'], 'slug' => $slug]);
        }
        PageCache::flush();

        return $category;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCategories::route('/')];
    }
}
