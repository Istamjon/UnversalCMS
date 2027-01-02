<?php

namespace App\Filament\Support;

use App\Cms\Content\EntryService;
use App\Cms\Content\Urls;
use App\Cms\Languages;
use App\Cms\PageCache;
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
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;
use UnitEnum;

use function Filament\Support\generate_icon_html;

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

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof Entry ? $record->label() : static::getModelLabel();
    }

    /** @return list<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['translations.title'];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return static::getEloquentQuery()->whereNull('deleted_at')->with('translations')->latest('updated_at');
    }

    public static function getGlobalSearchResultsLimit(): int
    {
        return 6;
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
            Flex::make([
                Action::make('back')->label(static::type()->plural())->tooltip(static::type()->plural())->icon(Heroicon::ArrowLeft)->iconButton()->color('gray')
                    ->url(fn () => static::getUrl()),
                TextInput::make('title')->label('Sarlavha')->hiddenLabel()->placeholder('Sarlavhani yozing')->required()->maxLength(255)->disabled($locked)
                    ->extraFieldWrapperAttributes(['class' => 'cms-title'])
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, ?string $old, Get $get, Set $set, $livewire) {
                        // Slug faqat hali saqlanmagan tarjimada sarlavhaga ergashadi.
                        if (! ($livewire->hasTranslation ?? false) && in_array($get('slug'), [null, '', EntryService::slugify((string) $old)], true)) {
                            $set('slug', EntryService::slugify((string) $state));
                        }
                    }),
                Actions::make(fn ($livewire) => $livewire->editorActions())->key('editor-actions')->grow(false),
            ])->from('lg')->extraAttributes(['class' => 'cms-editor-bar']),
            Grid::make(['default' => 1, 'lg' => 3])->extraAttributes(['class' => 'cms-editor'])->schema([
                Tabs::make('Tahrirlash')->tabs([
                    Tab::make('Kontent')->schema([
                        Group::make([
                            BlockForms::builder()->disabled($locked),
                            View::make('filament.insert-menu')->visible(fn (?Entry $record) => ! $locked($record)),
                        ])->extraAttributes(['class' => 'cms-blocks']),
                    ]),
                    Tab::make('Meta')->schema([
                        TextInput::make('slug')->label('Manzil (slug)')->maxLength(140)->disabled($locked)->live(onBlur: true)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->validationMessages(['regex' => 'Faqat kichik lotin harflari, raqam va chiziqcha.'])
                            ->helperText('Bo\'sh qoldirsangiz, sarlavhadan yaratiladi.'),
                        Toggle::make('redirect')->label('Eski manzildan 301 yo\'naltirish yaratilsin')->default(true)
                            ->visible(fn (Get $get, $livewire) => ($livewire->liveSlug ?? null) && $get('slug') !== $livewire->liveSlug)
                            ->helperText('Sahifa nashrda. Manzil o\'zgarsa, eski havolalar va qidiruv natijalari shu orqali saqlanadi.'),
                        Textarea::make('excerpt')->label('Qisqa tavsif')->rows(3)->maxLength(500)->disabled($locked)
                            ->helperText('Ro\'yxatlarda ko\'rinadi va meta description bo\'sh bo\'lsa, o\'rniga ishlatiladi.'),
                        ...(static::type() === EntryType::Page ? [
                            Select::make('parent_id')->label('Ota sahifa')->searchable()->disabled($locked)->helperText('Barcha tillar uchun umumiy.')
                                ->options(fn (?Entry $record) => Entry::with('translations')->where('type', 'page')->when($record, fn ($q) => $q->whereKeyNot($record->id))->get()->mapWithKeys(fn ($e) => [$e->id => $e->label()])),
                        ] : []),
                        ...(static::metaFields($locked) ? [
                            Fieldset::make(static::type()->label().' ma\'lumotlari, barcha tillar uchun umumiy')->columns(2)->schema(static::metaFields($locked)),
                        ] : []),
                    ]),
                    Tab::make('SEO')->schema([static::seoFields()]),
                ])->columnSpan(['lg' => 2]),
                Group::make([
                    View::make('filament.entry-state')->viewData(['type' => static::type()]),
                    ToggleButtons::make('status')->label(fn ($livewire) => new HtmlString('Holat '.Languages::mark($livewire->lang)))->validationAttribute('holat')->required()->default('draft')
                        ->grouped()->disabled($locked)
                        ->options(fn ($state) => $user->allows('content.publish') || in_array($state, ['published', Status::Published], true)
                            ? Status::class : ['draft' => 'Qoralama', 'review' => 'Tekshiruvda']),
                    DateTimePicker::make('published_at')->label('Nashr vaqti')->seconds(false)->disabled(fn () => ! $user->allows('content.publish'))
                        ->helperText('Kelajakdagi vaqtni tanlasangiz, sahifa o\'sha paytda o\'zi chiqadi.'),
                    Group::make([
                        Text::make('Barcha tillar uchun umumiy'),
                        Select::make('user_id')->label('Muallif')->searchable()->visible(fn () => $user->allows('content.edit'))
                            ->options(fn () => User::orderBy('name')->pluck('name', 'id')),
                        ...(static::type() === EntryType::Post ? [
                            Select::make('categories')->label('Kategoriyalar')->multiple()->disabled($locked)
                                ->options(fn () => Category::with('translations')->orderBy('sort')->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()])),
                        ] : []),
                        MediaSelect::make('media_id')->label('Asosiy rasm')->disabled($locked),
                    ])->extraAttributes(['class' => 'cms-aside-shared']),
                ])->columnSpan(['lg' => 1])->extraAttributes(['class' => 'cms-aside']),
            ]),
        ]);
    }

    /** @return list<Component> */
    protected static function metaFields(\Closure $locked): array
    {
        return [];
    }

    private static function seoFields(): Group
    {
        $count = fn (int $from, int $to) => fn (?string $state) => mb_strlen((string) $state)." belgi, tavsiya {$from}-{$to}";

        return Group::make()->columns(2)->schema([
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
                TextColumn::make('label')->label('Sarlavha')->html()->wrap()->state(function (Entry $r) {
                    $t = $r->translation(Languages::default()) ?? $r->translations->first();
                    $image = $r->media ? '<img src="'.e($r->media->thumb()).'" alt="" loading="lazy">' : generate_icon_html(static::getNavigationIcon())?->toHtml();

                    return new HtmlString('<span class="cms-entry"><span class="cms-tile">'.$image.'</span><span><b>'.e($r->label()).'</b>'
                        .($t ? '<small>'.e(Urls::path($t->setRelation('entry', $r))).'</small>' : '').'</span></span>');
                })
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('translations', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('languages')->label('Tillar')->html()->state(function (Entry $r) {
                    $html = '';
                    foreach (Languages::options() as $code => $name) {
                        $t = $r->translation($code);
                        $state = ! $t ? 'none' : ($t->isScheduled() ? 'scheduled' : $t->status->value);
                        $title = $name.': '.(! $t ? 'tarjima yo\'q' : ($t->isScheduled() ? $t->published_at->inSiteTime()->format('d.m.Y H:i').' da chiqadi' : $t->status->getLabel()));
                        $html .= '<a class="cms-lang cms-lang-'.$state.'" title="'.e($title).'" aria-label="'.e($title).'" href="'.e(static::getUrl('edit', ['record' => $r, 'lang' => $code])).'">'.Languages::mark($code).'</a>';
                    }

                    return new HtmlString($html);
                }),
                TextColumn::make('author.name')->label('Muallif')->toggleable(),
                TextColumn::make('updated_at')->label('O\'zgargan')->since()->sortable()->toggleable(),
            ])
            ->filters([
                Filter::make('translation')->schema([
                    Select::make('locale')->label('Til')->native(false)->allowHtml()->options(fn () => Languages::markOptions()),
                    Select::make('status')->label('Holat')->options(['missing' => 'Tarjima yo\'q'] + collect(Status::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()])->all()),
                ])->query(function (Builder $query, array $data) {
                    $match = fn ($q) => $q->when($data['locale'] ?? null, fn ($w, $l) => $w->where('locale', $l))
                        ->when(($data['status'] ?? null) && $data['status'] !== 'missing', fn ($w) => $w->where('status', $data['status']));
                    if (($data['status'] ?? null) === 'missing') {
                        return ($data['locale'] ?? null) ? $query->whereDoesntHave('translations', $match) : $query->has('translations', '<', count(Languages::codes()));
                    }

                    return empty(array_filter($data)) ? $query : $query->whereHas('translations', $match);
                })->indicateUsing(fn (array $data) => array_filter($data) ? Indicator::make(new HtmlString('<span class="cms-flags">Tarjima: '.(($data['locale'] ?? null) ? Languages::mark($data['locale']) : '').e(($data['status'] ?? null) === 'missing' ? 'yo\'q' : Status::tryFrom($data['status'] ?? '')?->getLabel()).'</span>')) : null),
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
                    RestoreAction::make()->after(fn () => PageCache::flush()),
                    ForceDeleteAction::make(),
                ]),
            ])
            ->emptyStateHeading(static::type()->plural().' hali yo\'q')
            ->emptyStateDescription('Birinchisini yaratish uchun yuqoridagi tugmani bosing.');
    }
}
