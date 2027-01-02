<?php

namespace App\Filament\Support;

use App\Cms\Content\ContentText;
use App\Cms\Content\EntryService;
use App\Cms\Content\Urls;
use App\Cms\Languages;
use App\Cms\PageCache;
use App\Enums\EntryType;
use App\Enums\Status;
use App\Filament\Resources\Categories\CategoryResource;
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
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\JsContent;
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
                View::make('filament.editor-state')->viewData(['type' => static::type()]),
                Actions::make(fn ($livewire) => $livewire->editorActions())->key('editor-actions')->grow(false),
            ])->from('lg')->extraAttributes(['class' => 'cms-editor-bar']),
            View::make('filament.draft-notice')->visible(fn ($livewire) => $livewire->draftAt !== null),
            Grid::make(['default' => 1, 'lg' => 3])->extraAttributes(['class' => 'cms-editor'])->schema([
                Group::make([
                    Section::make()->extraAttributes(['class' => 'cms-sheet'])->schema([
                        TextInput::make('title')->label('Sarlavha')->hiddenLabel()->placeholder('Sarlavhani yozing')->required()->maxLength(255)->disabled($locked)
                            ->extraFieldWrapperAttributes(['class' => 'cms-title'])->belowContent(static::counter('title', 255))
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, ?string $old, Get $get, Set $set, $livewire) {
                                // Slug faqat hali saqlanmagan tarjimada sarlavhaga ergashadi.
                                if (! ($livewire->hasTranslation ?? false) && in_array($get('slug'), [null, '', EntryService::slugify((string) $old)], true)) {
                                    $set('slug', EntryService::slugify((string) $state));
                                }
                            }),
                        Group::make([
                            BlockForms::builder()->disabled($locked),
                            View::make('filament.insert-menu')->visible(fn (?Entry $record) => ! $locked($record)),
                        ])->extraAttributes(['class' => 'cms-blocks']),
                        View::make('filament.editor-footer'),
                    ]),
                    static::seoSection(),
                ])->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make('Nashr')->schema([
                        View::make('filament.entry-state')->viewData(['type' => static::type()]),
                        ToggleButtons::make('status')->label(fn ($livewire) => new HtmlString('Holat '.Languages::mark($livewire->lang)))->validationAttribute('holat')->required()->default('draft')
                            ->grouped()->disabled($locked)
                            ->options(fn ($state) => $user->allows('content.publish') || in_array($state, ['published', Status::Published], true)
                                ? Status::class : ['draft' => 'Qoralama', 'review' => 'Tekshiruvda']),
                        TextInput::make('slug')->label('Manzil (slug)')->maxLength(140)->disabled($locked)->live(onBlur: true)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->validationMessages(['regex' => 'Faqat kichik lotin harflari, raqam va chiziqcha.'])
                            ->prefix(fn ($livewire) => static::slugPrefix($livewire->lang))->placeholder('Sarlavhadan olinadi')
                            ->hintAction(static::fillAction('slug', 'Sarlavhadan olish', $locked, fn (array $data) => EntryService::slugify((string) ($data['title'] ?? '')), 'Avval sarlavhani yozing.')),
                        Toggle::make('redirect')->label('Eski manzildan 301 redirect')->default(true)
                            ->visible(fn (Get $get, $livewire) => ($livewire->liveSlug ?? null) && $get('slug') !== $livewire->liveSlug)
                            ->helperText('Eski havolalar ishlayveradi.'),
                        DateTimePicker::make('published_at')->label('Nashr vaqti')->seconds(false)->disabled(fn () => ! $user->allows('content.publish'))
                            ->helperText('Kelajak vaqt tanlansa, o\'shanda chiqadi.'),
                    ]),
                    Section::make()->schema([
                        Textarea::make('excerpt')->label('Qisqa tavsif')->rows(3)->maxLength(500)->disabled($locked)->placeholder('Ro\'yxatlarda va sarlavha ostida chiqadi')
                            ->belowContent(static::counter('excerpt', 500))
                            ->hintAction(static::fillAction('excerpt', 'Matndan olish', $locked, fn (array $data) => ContentText::of($data['blocks'] ?? [])->summary(220))),
                    ]),
                    Section::make(static::type() === EntryType::Post ? 'Rasm va kategoriya' : 'Rasm va joylashuv')->description('Hamma til uchun umumiy')->schema([
                        MediaSelect::make('media_id')->label('Asosiy rasm')->disabled($locked)
                            ->hintAction(static::fillAction('media_id', 'Matndan olish', $locked, fn (array $data) => ContentText::of($data['blocks'] ?? [])->firstImage()?->id, 'Matnda rasm yo\'q.')),
                        ...(static::type() === EntryType::Post ? [
                            Select::make('categories')->label('Kategoriyalar')->multiple()->disabled($locked)->placeholder('Tanlang')
                                ->options(fn () => Category::with('translations')->orderBy('sort')->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()]))
                                ->createOptionForm(fn () => $user->can('create', Category::class) ? [
                                    TextInput::make('name')->label(fn ($livewire) => new HtmlString('Nomi '.Languages::mark($livewire->lang)))->validationAttribute('nomi')->required()->maxLength(160)->autofocus(),
                                ] : null)
                                ->createOptionUsing(fn (array $data, $livewire) => CategoryResource::persist(new Category, ['sort' => Category::max('sort') + 1, 't' => [$livewire->lang => ['name' => $data['name']]]])->id)
                                ->createOptionAction(fn (Action $action) => $action->label('Yangi kategoriya')->tooltip('Yangi kategoriya')->modalHeading('Yangi kategoriya')->modalSubmitActionLabel('Qo\'shish')->modalWidth('md')),
                        ] : [
                            Select::make('parent_id')->label('Ota sahifa')->searchable()->disabled($locked)->placeholder('Yo\'q')
                                ->options(fn (?Entry $record) => Entry::with('translations')->where('type', 'page')->when($record, fn ($q) => $q->whereKeyNot($record->id))->get()->mapWithKeys(fn ($e) => [$e->id => $e->label()])),
                        ]),
                        Select::make('user_id')->label('Muallif')->searchable()->default(fn () => $user->id)->visible(fn () => $user->allows('content.edit'))
                            ->options(fn () => User::orderBy('name')->pluck('name', 'id')),
                        ...static::metaFields($locked),
                    ]),
                ])->columnSpan(['lg' => 1])->extraAttributes(['class' => 'cms-aside']),
            ]),
        ]);
    }

    /** @return list<Component> */
    protected static function metaFields(\Closure $locked): array
    {
        return [];
    }

    /** Belgilar soni brauzerda sanaladi, har harfda serverga so'rov ketmaydi. */
    private static function counter(string $field, int $max, int $min = 0): JsContent
    {
        return JsContent::make("((n) => n + ' / {$max}'".($min ? " + (n && (n < {$min} || n > {$max}) ? ', {$min}-{$max} tavsiya etiladi' : '')" : '').")([...(\$get('{$field}') ?? '')].length)");
    }

    private static function slugPrefix(string $locale): string
    {
        return rtrim(static::type()->hasArchive() ? Urls::archive(static::type(), $locale) : Urls::home($locale), '/').'/';
    }

    /** Maydonni yozilgan matndan to'ldiradi. Tashqi xizmat ishlatilmaydi. */
    private static function fillAction(string $field, string $label, ?\Closure $hidden, \Closure $value, string $empty = 'Avval matn yozing.'): Action
    {
        return Action::make('fill_'.str_replace('.', '_', $field))->label($label)->icon(Heroicon::OutlinedSparkles)->color('primary')
            ->hidden($hidden ?? false)
            ->action(function (Set $set, $livewire) use ($field, $value, $empty) {
                $result = $value($livewire->data ?? [], $livewire->lang);
                blank($result) ? Notification::make()->warning()->title($empty)->send() : $set($field, $result, shouldCallUpdatedHooks: true);
            });
    }

    private static function seoSection(): Section
    {
        return Section::make('SEO')->extraAttributes(['class' => 'cms-seo'])->schema([
            Grid::make(['default' => 1, 'xl' => 5])->schema([
                Group::make([
                    Textarea::make('seo.description')->label('Meta description')->rows(4)->maxLength(400)->placeholder('Bo\'sh bo\'lsa, qisqa tavsifdan olinadi')
                        ->belowContent(static::counter('seo.description', 160, 120))
                        ->hintAction(static::fillAction('seo.description', 'Avtomatik to\'ldirish', null, fn (array $data) => ContentText::of($data['blocks'] ?? [])->summary(160))),
                    TagsInput::make('seo.keywords')->label('Kalit so\'zlar')->placeholder('Yozib, Enter bosing')->splitKeys([','])->reorderable()
                        ->nestedRecursiveRules(['max:60'])->helperText('Birinchisi asosiy: baho shu so\'z bo\'yicha hisoblanadi.')
                        ->hintAction(static::fillAction('seo.keywords', 'Avtomatik tanlash', null, fn (array $data) => ContentText::of($data['blocks'] ?? [])->keywords((string) ($data['title'] ?? '')))),
                ])->columnSpan(['xl' => 3]),
                View::make('filament.seo-health')->columnSpan(['xl' => 2]),
            ]),
            Section::make('Qo\'shimcha')->collapsed()->compact()->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('seo.title')->label('Title')->maxLength(200)->placeholder('Bo\'sh bo\'lsa, shablondan olinadi')->belowContent(static::counter('seo.title', 60, 30))->columnSpanFull(),
                Select::make('seo.robots')->label('Robots')->placeholder('index, follow')->options([
                    'noindex, follow' => 'noindex, follow', 'index, nofollow' => 'index, nofollow', 'noindex, nofollow' => 'noindex, nofollow',
                ]),
                TextInput::make('seo.canonical')->label('Canonical')->url()->placeholder('Shu sahifaning o\'zi'),
                TextInput::make('seo.og_title')->label('Ijtimoiy tarmoq sarlavhasi')->maxLength(200),
                Select::make('seo.twitter_card')->label('Twitter kartasi')->placeholder('Avtomatik')->options(['summary' => 'Kichik rasm', 'summary_large_image' => 'Katta rasm']),
                Textarea::make('seo.og_description')->label('Ijtimoiy tarmoq matni')->rows(2)->maxLength(400)->columnSpanFull(),
                MediaSelect::make('seo.og_media_id')->label('Ijtimoiy tarmoq rasmi')->columnSpanFull(),
            ]),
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
                TextColumn::make('languages')->label('Tillar')->html()->disabledClick()->state(function (Entry $r) {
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
                    })->modalDescription('Savatga o\'tadi, keyin tiklash mumkin.'),
                    RestoreAction::make()->after(fn () => PageCache::flush()),
                    ForceDeleteAction::make(),
                ]),
            ]);
    }
}
