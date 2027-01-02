<?php

namespace App\Filament\Resources\Media;

use App\Cms\Languages;
use App\Cms\Media\MediaUsage;
use App\Filament\Support\TranslatedResource;
use App\Models\Media;
use App\Models\MediaFolder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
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
    use TranslatedResource;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = Media::class;

    protected static ?string $slug = 'media';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Kontent';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'fayl';

    protected static ?string $pluralModelLabel = 'Media';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('Nomi'))->required()->maxLength(240),
            Select::make('folder_id')->label(__('Papka'))->options(fn () => static::folders())->placeholder(__('Papkasiz'))
                ->visible(fn () => auth()->user()->allows('media.manage')),
            Fieldset::make(__('Alt matn'))->columns(1)->visible(fn (?Media $record) => (bool) $record?->isImage())->schema(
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
        $list = ($table->getLivewire()->mode ?? 'grid') === 'list';

        return $table->extraAttributes(['class' => $list ? 'cms-media-list' : 'cms-gallery'])->defaultSort('id', 'desc')->paginated([24, 48, 96])
            ->contentGrid($list ? null : ['md' => 2, 'xl' => 4, '2xl' => 5])
            ->columns($list ? static::listColumns() : static::gridColumns())
            ->filters([
                SelectFilter::make('folder_id')->label(__('Papka'))->options(fn () => static::folders()),
                Filter::make('no_alt')->label(__('Alt matni yo\'q'))->toggle()->query(fn (Builder $query) => $query->where('mime', 'like', 'image/%')->where(function ($q) {
                    foreach (Languages::codes() as $code) {
                        $q->orWhereNull('alt->'.$code)->orWhere('alt->'.$code, '');
                    }
                })),
                Filter::make('images')->label(__('Faqat rasmlar'))->toggle()->query(fn (Builder $query) => $query->where('mime', 'like', 'image/%')),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('open')->label(__('Ochish'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')->iconButton()->tooltip(__('Ochish'))->url(fn (Media $r) => $r->url(), true),
                DeleteAction::make()->iconButton()->tooltip(__('O\'chirish'))->modalDescription(fn (Media $record) => MediaUsage::warning($record)),
            ])
            ->toolbarActions([
                BulkAction::make('move')->label(__('Papkaga ko\'chirish'))->modalSubmitActionLabel(__('Ko\'chirish'))->modalWidth('md')->icon(Heroicon::OutlinedFolder)->visible(fn () => auth()->user()->allows('media.manage'))
                    ->schema([Select::make('folder_id')->label(__('Papka'))->options(fn () => static::folders())->placeholder(__('Papkasiz'))])
                    ->action(fn ($records, array $data) => Media::whereKey($records->modelKeys())->update(['folder_id' => $data['folder_id']]))
                    ->successNotificationTitle(__('Ko\'chirildi'))->after(fn (BulkAction $action) => $action->success())->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make()->modalDescription(fn ($records) => ($n = $records->filter(fn (Media $r) => MediaUsage::isUsed($r))->count())
                    ? __(':n ta fayl saytda ishlatilgan, u yerda ko\'rinmay qoladi. Tiklab bo\'lmaydi.', ['n' => $n]) : __('Tiklab bo\'lmaydi.')),
            ]);
    }

    /** @return list<Stack> */
    private static function gridColumns(): array
    {
        return [
            Stack::make([
                ImageColumn::make('preview')->state(fn (Media $r) => url($r->isImage() ? $r->thumb() : '/cms/file.svg'))->height(150)->width('100%')->checkFileExistence(false)
                    ->extraImgAttributes(['class' => 'cms-thumb', 'loading' => 'lazy']),
                TextColumn::make('name')->searchable()->limit(36)->weight('medium'),
                TextColumn::make('info')->color('gray')->size('sm')->state(fn (Media $r) => static::info($r)),
                static::missingAlt(),
            ])->space(2),
        ];
    }

    /** @return list<TextColumn> */
    private static function listColumns(): array
    {
        return [
            TextColumn::make('name')->label(__('Nomi'))->searchable()->sortable()->html()->wrap()->formatStateUsing(fn (Media $record) => new HtmlString(
                '<span class="cms-entry"><span class="cms-tile"><img src="'.e($record->isImage() ? $record->thumb() : '/cms/file.svg').'" alt="" loading="lazy"></span><span><b>'.e($record->name).'</b></span></span>')),
            TextColumn::make('type')->label(__('Turi'))->state(fn (Media $r) => strtoupper(pathinfo($r->path, PATHINFO_EXTENSION))),
            TextColumn::make('size')->label(__('Hajmi'))->sortable()->formatStateUsing(fn (int $state) => Number::fileSize($state)),
            TextColumn::make('width')->label(__('O\'lchami'))->formatStateUsing(fn (Media $record) => "{$record->width}x{$record->height}")->placeholder('-')->toggleable(),
            TextColumn::make('folder.name')->label(__('Papka'))->placeholder(__('Papkasiz'))->toggleable(),
            static::missingAlt()->label(__('Alt matn')),
            TextColumn::make('created_at')->label(__('Yuklangan'))->date('d.m.Y')->sortable()->toggleable(),
        ];
    }

    private static function missingAlt(): TextColumn
    {
        return TextColumn::make('missing')->html()->color('danger')->size('sm')->state(fn (Media $r) => $r->isImage() && ($m = array_filter(Languages::codes(), fn ($c) => $r->altFor($c) === '')) ? new HtmlString('<span class="cms-flags">'.e(__('Alt yo\'q')).': '.Languages::marks($m).'</span>') : null);
    }

    public static function info(Media $media): string
    {
        return strtoupper(pathinfo($media->path, PATHINFO_EXTENSION)).', '.Number::fileSize($media->size).($media->width ? ", {$media->width}x{$media->height}" : '');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMedia::route('/')];
    }
}
