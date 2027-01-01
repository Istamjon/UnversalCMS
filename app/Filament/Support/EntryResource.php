<?php

namespace App\Filament\Support;

use App\Cms\Content\EntryService;
use App\Cms\Languages;
use App\Enums\EntryType;
use App\Enums\Status;
use App\Models\Category;
use App\Models\Entry;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;
use UnitEnum;

/** To'rtta kontent turining umumiy qismi. Har til alohida tahrirlanadi, til sahifa boshida almashtiriladi. */
abstract class EntryResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = Entry::class;

    protected static string|UnitEnum|null $navigationGroup = 'Kontent';

    abstract public static function type(): EntryType;

    public static function getModelLabel(): string
    {
        return static::type()->label();
    }

    public static function getPluralModelLabel(): string
    {
        return static::type()->plural();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScope(SoftDeletingScope::class)->where('type', static::type()->value);
    }

    public static function getRecordTitle(?\Illuminate\Database\Eloquent\Model $record): string
    {
        return $record instanceof Entry ? $record->label() : static::getModelLabel();
    }

    /** Muallif va SEO mutaxassisi nima qila olishini forma ham ko'rsatadi, tekshiruv esa EntryService ichida. */
    private static function canContent(?Entry $record): bool
    {
        $user = auth()->user();

        return $user->allows('content.edit') || ($user->allows('content.own') && (! $record || $record->user_id === $user->id));
    }

    public static function form(Schema $schema): Schema
    {
        $locked = fn (?Entry $record) => ! static::canContent($record);
        $user = auth()->user();

        return $schema->columns(1)->components([
            Grid::make(['default' => 1, 'lg' => 3])->schema([
                Group::make([
                    Section::make()->schema([
                        TextInput::make('title')->label('Sarlavha')->required()->maxLength(255)->disabled($locked)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, ?string $old, Get $get, Set $set, $livewire) {
                                // Slug faqat hali saqlanmagan tarjimada sarlavhaga ergashadi.
                                if (! ($livewire->hasTranslation ?? false) && in_array($get('slug'), [null, '', EntryService::slugify((string) $old)], true)) {
                                    $set('slug', EntryService::slugify((string) $state));
                                }
                            }),
                        TextInput::make('slug')->label('Manzil (slug)')->maxLength(140)->disabled($locked)->live(onBlur: true)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->validationMessages(['regex' => 'Faqat kichik lotin harflari, raqam va chiziqcha.'])
                            ->helperText('Bo\'sh qoldirsangiz, sarlavhadan yaratiladi.'),
                        Toggle::make('redirect')->label('Eski manzildan 301 yo\'naltirish yaratilsin')->default(true)
                            ->visible(fn (Get $get, $livewire) => ($livewire->liveSlug ?? null) && $get('slug') !== $livewire->liveSlug)
                            ->helperText('Sahifa nashrda. Manzil o\'zgarsa, eski havolalar va qidiruv natijalari shu orqali saqlanadi.'),
                        Textarea::make('excerpt')->label('Qisqa tavsif')->rows(2)->maxLength(500)->disabled($locked)
                            ->helperText('Ro\'yxatlarda ko\'rinadi va meta description bo\'sh bo\'lsa, o\'rniga ishlatiladi.'),
                    ]),
                    Tabs::make()->contained(false)->tabs([
                        Tab::make('Kontent')->icon(Heroicon::OutlinedDocumentText)->schema([
                            BlockForms::builder()->disabled($locked),
                        ]),
                        Tab::make('SEO')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([static::seoSection()]),
                    ]),
                ])->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make('Nashr')->schema([
                        Select::make('status')->label('Holat')->native(false)->required()->default('draft')->selectablePlaceholder(false)->disabled($locked)
                            ->options(fn ($state) => $user->allows('content.publish') || in_array($state, ['published', Status::Published], true)
                                ? Status::class : ['draft' => 'Qoralama', 'review' => 'Tekshiruvda']),
                        DateTimePicker::make('published_at')->label('Nashr vaqti')->seconds(false)->disabled(fn () => ! $user->allows('content.publish'))
                            ->helperText('Kelajakdagi vaqtni tanlasangiz, sahifa o\'sha paytda o\'zi chiqadi.'),
                    ]),
                    Section::make('Barcha tillar uchun umumiy')->schema([
                        MediaSelect::make('media_id')->label('Asosiy rasm')->disabled($locked),
                        ...(static::type() === EntryType::Page ? [
                            Select::make('parent_id')->label('Ota sahifa')->searchable()->disabled($locked)
                                ->options(fn (?Entry $record) => Entry::with('translations')->where('type', 'page')->when($record, fn ($q) => $q->whereKeyNot($record->id))->get()->mapWithKeys(fn ($e) => [$e->id => $e->label()])),
                        ] : []),
                        ...(static::type() === EntryType::Post ? [
                            Select::make('categories')->label('Kategoriyalar')->multiple()->disabled($locked)
                                ->options(fn () => Category::with('translations')->orderBy('sort')->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()])),
                        ] : []),
                        ...static::metaFields($locked),
                        Select::make('user_id')->label('Muallif')->searchable()->visible(fn () => $user->allows('content.edit'))
                            ->options(fn () => User::orderBy('name')->pluck('name', 'id')),
                    ]),
                ])->columnSpan(['lg' => 1]),
            ]),
        ]);
    }

    /** @return list<\Filament\Schemas\Components\Component> */
    protected static function metaFields(\Closure $locked): array
    {
        return [];
    }

    private static function seoSection(): Section
    {
        $count = fn (int $from, int $to) => fn (?string $state) => mb_strlen((string) $state)." belgi, tavsiya {$from}-{$to}";

        return Section::make()->columns(2)->schema([
            TextInput::make('seo.title')->label('Title')->maxLength(200)->live(debounce: 600)->hint($count(30, 60))->columnSpanFull()
                ->helperText('Bo\'sh bo\'lsa, sozlamalardagi shablondan yasaladi.'),
            Textarea::make('seo.description')->label('Meta description')->rows(3)->maxLength(400)->live(debounce: 600)->hint($count(120, 160))->columnSpanFull(),
            Select::make('seo.robots')->label('Robots')->placeholder('index, follow')->options([
                'noindex, follow' => 'noindex, follow', 'index, nofollow' => 'index, nofollow', 'noindex, nofollow' => 'noindex, nofollow',
            ]),
            TextInput::make('seo.canonical')->label('Canonical')->url()->placeholder('Shu sahifaning o\'zi'),
            TextInput::make('seo.og_title')->label('Ijtimoiy tarmoq sarlavhasi')->maxLength(200),
            Select::make('seo.twitter_card')->label('Twitter kartasi')->placeholder('Avtomatik')->options(['summary' => 'Kichik rasm', 'summary_large_image' => 'Katta rasm']),
            Textarea::make('seo.og_description')->label('Ijtimoiy tarmoq matni')->rows(2)->maxLength(400)->columnSpanFull(),
            MediaSelect::make('seo.og_media_id')->label('Ijtimoiy tarmoq rasmi')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['translations', 'author', 'media']))
            ->defaultSort('updated_at', 'desc')
            ->recordUrl(fn (Entry $record) => auth()->user()->can('update', $record) && ! $record->trashed() ? static::getUrl('edit', ['record' => $record]) : null)
            ->columns([
                ImageColumn::make('thumb')->label('')->state(fn (Entry $r) => $r->media ? url($r->media->thumb()) : null)->imageSize(40)->square()->checkFileExistence(false),
                TextColumn::make('label')->label('Sarlavha')->state(fn (Entry $r) => $r->label())->weight('medium')->wrap()
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('translations', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('languages')->label('Tillar')->html()->state(function (Entry $r) {
                    $html = '';
                    foreach (Languages::options() as $code => $name) {
                        $t = $r->translation($code);
                        $state = ! $t ? 'none' : ($t->isScheduled() ? 'scheduled' : $t->status->value);
                        $title = $name.': '.(! $t ? 'tarjima yo\'q' : ($t->isScheduled() ? $t->published_at->inSiteTime()->format('d.m.Y H:i').' da chiqadi' : $t->status->getLabel()));
                        $html .= '<a class="cms-lang cms-lang-'.$state.'" title="'.e($title).'" href="'.e(static::getUrl('edit', ['record' => $r, 'lang' => $code])).'">'.e(strtoupper($code)).'</a>';
                    }

                    return new HtmlString($html);
                }),
                TextColumn::make('author.name')->label('Muallif')->toggleable(),
                TextColumn::make('updated_at')->label('O\'zgargan')->since()->sortable()->toggleable(),
            ])
            ->filters([
                Filter::make('translation')->schema([
                    Select::make('locale')->label('Til')->options(fn () => Languages::options()),
                    Select::make('status')->label('Holat')->options(['missing' => 'Tarjima yo\'q'] + collect(Status::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()])->all()),
                ])->query(function (Builder $query, array $data) {
                    $match = fn ($q) => $q->when($data['locale'] ?? null, fn ($w, $l) => $w->where('locale', $l))
                        ->when(($data['status'] ?? null) && $data['status'] !== 'missing', fn ($w) => $w->where('status', $data['status']));
                    if (($data['status'] ?? null) === 'missing') {
                        return ($data['locale'] ?? null) ? $query->whereDoesntHave('translations', $match) : $query->has('translations', '<', count(Languages::codes()));
                    }

                    return empty(array_filter($data)) ? $query : $query->whereHas('translations', $match);
                })->indicateUsing(fn (array $data) => array_filter($data) ? 'Tarjima: '.implode(', ', array_filter($data)) : null),
                ...(static::type() === EntryType::Post ? [SelectFilter::make('categories')->label('Kategoriya')
                    ->options(fn () => Category::with('translations')->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()]))
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->whereHas('categories', fn ($q) => $q->whereKey($data['value'])) : $query)] : []),
                TrashedFilter::make()->label('Savat'),
            ])
            ->recordActions([
                EditAction::make()->hidden(fn (Entry $record) => $record->trashed()),
                ActionGroup::make([
                    DeleteAction::make()->using(function (Entry $record) {
                        app(EntryService::class)->delete(auth()->user(), $record);

                        return true;
                    }),
                    RestoreAction::make()->after(fn () => \App\Cms\PageCache::flush()),
                    ForceDeleteAction::make(),
                ]),
            ])
            ->emptyStateHeading(static::type()->plural().' hali yo\'q')
            ->emptyStateDescription('Birinchisini yaratish uchun yuqoridagi tugmani bosing.');
    }
}
