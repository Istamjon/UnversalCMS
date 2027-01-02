<?php

namespace App\Filament\Resources\Languages;

use App\Cms\Languages;
use App\Cms\LocaleFile;
use App\Filament\Pages\ThemeTranslations;
use App\Filament\Support\TranslatedResource;
use App\Models\EntryTranslation;
use App\Models\Language;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class LanguageResource extends Resource
{
    use TranslatedResource;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = Language::class;

    protected static ?string $slug = 'languages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static string|UnitEnum|null $navigationGroup = 'Lokalizatsiya';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'til';

    protected static ?string $pluralModelLabel = 'Tillar';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('Nomi'))->required()->maxLength(60),
            TextInput::make('code')->label(__('Kod'))->required()->unique(ignoreRecord: true)->disabledOn('edit')
                ->rule(fn (?Language $record) => function (string $attribute, $value, $fail) use ($record) {
                    if (! $record && $error = LocaleFile::codeError((string) $value)) {
                        $fail($error);
                    }
                })
                ->helperText(__('uz, ru, en. Keyin o\'zgarmaydi.')),
            TextInput::make('hreflang')->label(__('Hreflang'))->required()->regex('/^[a-z]{2,3}(-[A-Z][a-z]{3})?(-[A-Z]{2})?$/')->unique(ignoreRecord: true)->helperText('uz-Latn, ru, en-US'),
            TextInput::make('sort')->label(__('Tartib'))->numeric()->default(0),
            Toggle::make('is_active')->label(__('Faol'))->default(true),
            Toggle::make('is_default')->label(__('Asosiy til'))->disabled(fn (?Language $record) => (bool) $record?->is_default)
                ->helperText(__('Almashsa, hamma sahifa manzili o\'zgaradi.')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')->columns([
            TextColumn::make('flag')->label(__('Bayroq'))->html()->state(fn (Language $record) => Languages::mark($record->code)),
            TextColumn::make('name')->label(__('Nomi'))->weight('medium'),
            TextColumn::make('code')->label(__('Kod'))->badge(),
            TextColumn::make('hreflang')->label(__('Hreflang')),
            IconColumn::make('is_default')->label(__('Asosiy'))->boolean(),
            IconColumn::make('is_active')->label(__('Faol'))->boolean(),
        ])->recordActions([
            Action::make('texts')->label(__('Matnlari'))->icon(Heroicon::OutlinedLanguage)->url(fn (Language $record) => ThemeTranslations::getUrl(['lang' => $record->code]))
                ->visible(fn (Language $record) => auth()->user()->canUseLocale($record->code)),
            Action::make('download')->label(__('Yuklab olish'))->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn (Language $record) => response()->streamDownload(fn () => print LocaleFile::export($record), "til-{$record->code}.json", ['Content-Type' => 'application/json'])),
            EditAction::make(),
            DeleteAction::make()->hidden(fn (Language $record) => $record->is_default || EntryTranslation::where('locale', $record->code)->exists()),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageLanguages::route('/')];
    }
}
