<?php

namespace App\Filament\Resources\Media;

use App\Cms\Languages;
use App\Models\Entry;
use App\Models\Media;
use App\Models\MediaFolder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use UnitEnum;

class MediaResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = Media::class;

    protected static ?string $slug = 'media';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Kontent';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'Fayl';

    protected static ?string $pluralModelLabel = 'Media';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nomi')->required()->maxLength(240),
            Select::make('folder_id')->label('Papka')->options(fn () => static::folders())->placeholder('Papkasiz')
                ->visible(fn () => auth()->user()->allows('media.manage')),
            Fieldset::make('Alt matn')->columns(1)->visible(fn (?Media $record) => (bool) $record?->isImage())->schema(
                collect(Languages::options())->map(fn ($name, $code) => TextInput::make('alt.'.$code)->label(Languages::mark($code))->validationAttribute($name)->maxLength(250))->values()->all()),
        ]);
    }

    /** @return array<int, string> */
    public static function folders(): array
    {
        return MediaFolder::orderBy('name')->pluck('name', 'id')->all();
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->contentGrid(['md' => 2, 'xl' => 3])->paginated([24, 48, 96])
            ->columns([
                Stack::make([
                    ImageColumn::make('preview')->state(fn (Media $r) => $r->isImage() ? url($r->thumb()) : null)->height(150)->width('100%')->checkFileExistence(false)
                        ->extraImgAttributes(['class' => 'cms-thumb', 'loading' => 'lazy']),
                    TextColumn::make('name')->searchable()->limit(36)->weight('medium'),
                    TextColumn::make('info')->color('gray')->size('sm')->state(fn (Media $r) => strtoupper(pathinfo($r->path, PATHINFO_EXTENSION)).', '.Number::fileSize($r->size).($r->width ? ", {$r->width}x{$r->height}" : '')),
                    TextColumn::make('missing')->html()->color('danger')->size('sm')->state(fn (Media $r) => $r->isImage() && ($m = array_filter(Languages::codes(), fn ($c) => $r->altFor($c) === '')) ? new HtmlString('<span class="cms-flags">Alt yo\'q: '.Languages::marks($m).'</span>') : null),
                ])->space(2),
            ])
            ->filters([
                SelectFilter::make('folder_id')->label('Papka')->options(fn () => static::folders()),
                Filter::make('no_alt')->label('Alt matni to\'liq emas')->toggle()->query(fn (Builder $query) => $query->where('mime', 'like', 'image/%')->where(function ($q) {
                    foreach (Languages::codes() as $code) {
                        $q->orWhereNull('alt->'.$code)->orWhere('alt->'.$code, '');
                    }
                })),
                Filter::make('images')->label('Faqat rasmlar')->toggle()->query(fn (Builder $query) => $query->where('mime', 'like', 'image/%')),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('open')->label('Ochish')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')->url(fn (Media $r) => $r->url(), true),
                DeleteAction::make()->modalDescription(fn (Media $record) => ($n = static::usage($record)) ? "Diqqat: bu fayl {$n} ta sahifada ishlatilgan. O'chirilsa, u yerda ko'rinmay qoladi." : 'Fayl butunlay o\'chiriladi.'),
            ])
            ->toolbarActions([
                BulkAction::make('move')->label('Papkaga ko\'chirish')->icon(Heroicon::OutlinedFolder)->visible(fn () => auth()->user()->allows('media.manage'))
                    ->schema([Select::make('folder_id')->label('Papka')->options(fn () => static::folders())->placeholder('Papkasiz')])
                    ->action(fn ($records, array $data) => Media::whereKey($records->modelKeys())->update(['folder_id' => $data['folder_id']])),
            ])
            ->emptyStateHeading('Fayllar hali yo\'q');
    }

    private static function usage(Media $media): int
    {
        return Entry::where('media_id', $media->id)->orWhereHas('translations', fn ($q) => $q->where('blocks', 'like', '%"media_id":'.$media->id.'%')
            ->orWhere('blocks', 'like', '%"media_id": '.$media->id.'%')->orWhere('blocks', 'like', '%"media_id":"'.$media->id.'"%')->orWhere('blocks', 'like', '%"media_id": "'.$media->id.'"%'))->count();
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMedia::route('/')];
    }
}
