<?php

namespace App\Filament\Support;

use App\Cms\Content\ContentText;
use App\Cms\Content\EntryService;
use App\Cms\Content\Fields;
use App\Cms\Content\Sanitizer;
use App\Cms\Content\Urls;
use App\Cms\Languages;
use App\Cms\Menus;
use App\Enums\EntryType;
use App\Enums\Status;
use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use App\Models\Entry;
use App\Models\Form as FormModel;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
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
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use UnitEnum;

use function Filament\Support\generate_icon_html;

/** To'rtta kontent turining umumiy qismi. Har til alohida tahrirlanadi, til sahifa boshida almashtiriladi. */
abstract class EntryResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = Entry::class;

    protected static string|UnitEnum|null $navigationGroup = 'Kontent';

    abstract public static function type(): EntryType;

    /** Yozuvsiz tekshiruvda policy turni bilmaydi, shuning uchun shu yerda aniqlanadi. */
    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        $user = auth()->user();
        $needs = match ($record ? null : $action) {
            'viewAny' => ['content.view'],
            'create' => ['content.edit', 'content.own'],
            'deleteAny', 'restoreAny', 'forceDeleteAny' => ['content.delete'],
            default => null,
        };
        if ($needs === null) {
            return parent::getAuthorizationResponse($action, $record);
        }

        return array_filter($needs, fn (string $ability) => $user?->allows($ability, static::type())) ? Response::allow() : Response::deny();
    }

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

        return $user->allows('content.edit', static::type()) || ($user->allows('content.own', static::type()) && (! $record || $record->user_id === $user->id));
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
                        TextInput::make('title')->label(__('Sarlavha'))->hiddenLabel()->placeholder(__('Sarlavhani yozing'))->required()->maxLength(255)->disabled($locked)
                            ->extraFieldWrapperAttributes(['class' => 'cms-title'])->belowContent(static::counter('title', 255))
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, ?string $old, Get $get, Set $set, $livewire) {
                                // Slug faqat hali saqlanmagan tarjimada sarlavhaga ergashadi.
                                if (! ($livewire->hasTranslation ?? false) && in_array($get('slug'), [null, '', EntryService::slugify((string) $old)], true)) {
                                    $set('slug', EntryService::slugify((string) $state));
                                }
                            }),
                        Group::make([
                            BlockForms::editor()->disabled($locked),
                            View::make('filament.insert-menu')->visible(fn (?Entry $record) => ! $locked($record)),
                        ])->extraAttributes(['class' => 'cms-blocks']),
                        View::make('filament.editor-footer'),
                    ]),
                    ...static::ownFields($locked),
                    static::seoSection(),
                ])->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make(__('Nashr'))->schema([
                        View::make('filament.entry-state')->viewData(['type' => static::type()]),
                        ToggleButtons::make('status')->label(__('Holat'))->validationAttribute(__('holat'))->required()->default('draft')
                            ->grouped()->disabled($locked)
                            ->options(fn ($state) => $user->allows('content.publish', static::type()) || in_array($state, ['published', Status::Published], true)
                                ? Status::class : ['draft' => __('Qoralama'), 'review' => __('Tekshiruvda')]),
                        TextInput::make('slug')->label(__('Manzil (slug)'))->maxLength(140)->disabled($locked)->live(onBlur: true)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->validationMessages(['regex' => __('Faqat kichik lotin harflari, raqam va chiziqcha.')])
                            ->prefix(fn ($livewire) => static::slugPrefix($livewire->lang))->placeholder(__('Sarlavhadan olinadi'))
                            ->hintAction(static::fillAction('slug', __('Sarlavhadan olish'), $locked, fn (array $data) => EntryService::slugify((string) ($data['title'] ?? '')), __('Avval sarlavhani yozing.'))),
                        Toggle::make('redirect')->label(__('Eski manzildan 301 redirect'))->default(true)
                            ->visible(fn (Get $get, $livewire) => ($livewire->liveSlug ?? null) && $get('slug') !== $livewire->liveSlug)
                            ->helperText(__('Eski havolalar ishlayveradi.')),
                        DateTimePicker::make('published_at')->label(__('Nashr vaqti'))->seconds(false)->disabled(fn () => ! $user->allows('content.publish', static::type()))
                            ->helperText(__('Kelajak vaqt tanlansa, o\'shanda chiqadi.')),
                    ]),
                    Section::make()->schema([
                        Textarea::make('excerpt')->label(__('Qisqa tavsif'))->rows(3)->maxLength(500)->disabled($locked)->placeholder(__('Ro\'yxatlarda va sarlavha ostida chiqadi'))
                            ->belowContent(static::counter('excerpt', 500))
                            ->hintAction(static::fillAction('excerpt', __('Matndan olish'), $locked, fn (array $data) => ContentText::of($data['blocks'] ?? [])->summary(220))),
                    ]),
                    Section::make(match (static::type()) {
                        EntryType::Post => __('Rasm va kategoriya'), EntryType::Page => __('Rasm va joylashuv'), default => __('Rasm va muallif')
                    })->description(__('Hamma til uchun umumiy'))->schema([
                        MediaSelect::make('media_id')->label(__('Asosiy rasm'))->disabled($locked)
                            ->hintAction(static::fillAction('media_id', __('Matndan olish'), $locked, fn (array $data) => ContentText::of($data['blocks'] ?? [])->firstImage()?->id, __('Matnda rasm yo\'q.'))),
                        ...match (static::type()) {
                            EntryType::Post => [
                                Select::make('categories')->label(__('Kategoriyalar'))->multiple()->disabled($locked)->placeholder(__('Tanlang'))
                                    ->options(fn () => Category::with('translations')->orderBy('sort')->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()]))
                                    ->createOptionForm(fn () => $user->can('create', Category::class) ? [
                                        TextInput::make('name')->label(__('Nomi'))->prefix(fn ($livewire) => Languages::mark($livewire->lang), isInline: true)->validationAttribute(__('nomi'))->required()->maxLength(160)->autofocus(),
                                    ] : null)
                                    ->createOptionUsing(fn (array $data, $livewire) => CategoryResource::persist(new Category, ['sort' => Category::max('sort') + 1, 't' => [$livewire->lang => ['name' => $data['name']]]])->id)
                                    ->createOptionAction(fn (Action $action) => $action->label(__('Yangi kategoriya'))->tooltip(__('Yangi kategoriya'))->modalHeading(__('Yangi kategoriya'))->modalSubmitActionLabel(__('Qo\'shish'))->modalWidth('md')),
                            ], EntryType::Page => [
                                Select::make('parent_id')->label(__('Ota sahifa'))->searchable()->disabled($locked)->placeholder(__('Yo\'q'))
                                    ->options(fn (?Entry $record) => Entry::with('translations')->where('type', 'page')->when($record, fn ($q) => $q->whereKeyNot($record->id))->get()->mapWithKeys(fn ($e) => [$e->id => $e->label()])),
                            ], default => []
                        },
                        Select::make('user_id')->label(__('Muallif'))->searchable()->default(fn () => $user->id)->visible(fn () => $user->allows('content.edit', static::type()))
                            ->options(fn () => User::orderBy('name')->pluck('name', 'id')),
                    ]),
                ])->columnSpan(['lg' => 1])->extraAttributes(['class' => 'cms-aside']),
            ]),
        ]);
    }

    /** Turning o'z maydonlari va paneldan qo'shilganlari: umumiylari "meta", til bo'yichalari "fields" ichida. @return list<Component> */
    private static function ownFields(\Closure $locked): array
    {
        $own = array_map(fn (array $f) => static::fieldInput($f)->disabled($locked), Fields::builtin(static::type()));
        $more = array_map(fn (array $f) => static::fieldInput($f)->disabled($locked), Fields::custom(static::type()));
        $section = fn (string $title, array $fields) => $fields ? [Section::make($title)->description(__('Bayroqli maydon har tilda alohida yoziladi, qolgani hamma til uchun bitta.'))
            ->columns(['default' => 1, 'md' => 2])->schema($fields)] : [];

        return [...$section(static::type() === EntryType::Job ? __('Vakansiya shartlari') : __('Loyiha haqida'), $own), ...$section(__('Qo\'shimcha maydonlar'), $more)];
    }

    private static function fieldInput(array $f): Field
    {
        $name = (($f['translatable'] ?? false) ? 'fields.' : 'meta.').$f['key'];
        $label = isset($f['label']) ? Fields::label($f, app()->getLocale()) : match ($f['key']) {
            'client' => __('Mijoz'), 'industry' => __('Soha'), 'year' => __('Yil'), 'project_url' => __('Loyiha havolasi'), 'result' => __('Natija'),
            'employment' => __('Bandlik turi'), 'location' => __('Ish joyi'), 'country' => __('Davlat'), 'remote' => __('Masofadan ishlash mumkin'),
            'salary_min' => __('Maosh, dan'), 'salary_max' => __('Maosh, gacha'), 'currency' => __('Valyuta'), 'deadline' => __('Ariza muddati'), 'form_id' => __('Ariza formasi'),
            default => $f['key'],
        };
        $input = match ($f['type']) {
            'textarea' => Textarea::make($name)->rows(3)->maxLength(5000)->columnSpanFull(),
            'number' => TextInput::make($name)->numeric()->minValue($f['min'] ?? null)->maxValue($f['max'] ?? null),
            'date' => DatePicker::make($name),
            'url' => TextInput::make($name)->maxLength(500)->placeholder(__('/sahifa yoki https://...'))
                ->rule(fn () => fn (string $attribute, mixed $value, \Closure $fail) => Sanitizer::url((string) $value) !== '' ?: $fail(__('Havola noto\'g\'ri. Masalan: /aloqa yoki https://sayt.uz'))),
            'toggle' => Toggle::make($name)->inline(false),
            'select' => Select::make($name)->placeholder(__('Tanlang'))->options(match ($f['key']) {
                'employment' => collect($f['options'])->mapWithKeys(fn ($o) => [$o => __("site.employment.{$o}")])->all(),
                'country' => collect($f['options'])->mapWithKeys(fn ($o) => [$o => \Locale::getDisplayRegion('-'.$o, app()->getLocale())])->all(),
                default => array_combine($f['options'] ?? [], $f['options'] ?? []),
            }),
            'media' => MediaSelect::make($name),
            'form' => Select::make($name)->placeholder(__('Formasiz'))->options(fn () => FormModel::orderBy('id')->pluck('name', 'id'))->helperText(__('Vakansiya ostida chiqadi.')),
            default => TextInput::make($name)->maxLength(255),
        };
        $input = match (isset($f['label']) ? '' : $f['key']) {
            'country' => $input->default('UZ')->helperText(__('Google vakansiyalar qidiruvi uchun.')),
            'currency' => $input->default('UZS'),
            'salary_max' => $input->gte('meta.salary_min')->validationMessages(['gte' => __('Boshlang\'ich maoshdan kam bo\'lmasin.')]),
            'deadline' => $input->helperText(__('Shu kundan keyin ro\'yxatdan chiqadi, sahifasida yopilgani yoziladi.')),
            default => $input,
        };

        return $input->label($label)->hint(($f['translatable'] ?? false) ? fn ($livewire) => Languages::mark($livewire->lang) : null);
    }

    /** Belgilar soni brauzerda sanaladi, har harfda serverga so'rov ketmaydi. */
    private static function counter(string $field, int $max, int $min = 0): JsContent
    {
        $hint = Js::from(', '.__(':min-:max tavsiya etiladi', ['min' => $min, 'max' => $max]));

        return JsContent::make("((n) => n + ' / {$max}'".($min ? " + (n && (n < {$min} || n > {$max}) ? {$hint} : '')" : '').")([...(\$get('{$field}') ?? '')].length)");
    }

    private static function slugPrefix(string $locale): string
    {
        return rtrim(static::type()->hasArchive() ? Urls::archive(static::type(), $locale) : Urls::home($locale), '/').'/';
    }

    /** Maydonni yozilgan matndan to'ldiradi. Tashqi xizmat ishlatilmaydi. */
    private static function fillAction(string $field, string $label, ?\Closure $hidden, \Closure $value, ?string $empty = null): Action
    {
        return Action::make('fill_'.str_replace('.', '_', $field))->label($label)->icon(Heroicon::OutlinedSparkles)->color('primary')
            ->hidden($hidden ?? false)
            ->action(function (Set $set, $livewire) use ($field, $value, $empty) {
                $result = $value($livewire->data ?? [], $livewire->lang);
                blank($result) ? Notification::make()->warning()->title($empty ?? __('Avval matn yozing.'))->send() : $set($field, $result, shouldCallUpdatedHooks: true);
            });
    }

    private static function seoSection(): Section
    {
        return Section::make(__('SEO'))->extraAttributes(['class' => 'cms-seo'])->schema([
            Grid::make(['default' => 1, 'xl' => 5])->schema([
                Group::make([
                    Textarea::make('seo.description')->label(__('Meta description'))->rows(4)->maxLength(400)->placeholder(__('Bo\'sh bo\'lsa, qisqa tavsifdan olinadi'))
                        ->belowContent(static::counter('seo.description', 160, 120))
                        ->hintAction(static::fillAction('seo.description', __('Avtomatik to\'ldirish'), null, fn (array $data) => ContentText::of($data['blocks'] ?? [])->summary(160))),
                    TagsInput::make('seo.keywords')->label(__('Kalit so\'zlar'))->placeholder(__('Yozib, Enter bosing'))->splitKeys([','])->reorderable()
                        ->nestedRecursiveRules(['max:60'])->helperText(__('Birinchisi asosiy: baho shu so\'z bo\'yicha hisoblanadi.'))
                        ->hintAction(static::fillAction('seo.keywords', __('Avtomatik tanlash'), null, fn (array $data) => ContentText::of($data['blocks'] ?? [])->keywords((string) ($data['title'] ?? '')))),
                ])->columnSpan(['xl' => 3]),
                View::make('filament.seo-health')->columnSpan(['xl' => 2]),
            ]),
            Section::make(__('Qo\'shimcha'))->collapsed()->compact()->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('seo.title')->label(__('Title'))->maxLength(200)->placeholder(__('Bo\'sh bo\'lsa, shablondan olinadi'))->belowContent(static::counter('seo.title', 60, 30))->columnSpanFull(),
                Select::make('seo.robots')->label(__('Robots'))->placeholder('index, follow')->options([
                    'noindex, follow' => 'noindex, follow', 'index, nofollow' => 'index, nofollow', 'noindex, nofollow' => 'noindex, nofollow',
                ]),
                TextInput::make('seo.canonical')->label(__('Canonical'))->url()->placeholder(__('Shu sahifaning o\'zi')),
                TextInput::make('seo.og_title')->label(__('Ijtimoiy tarmoq sarlavhasi'))->maxLength(200),
                Select::make('seo.twitter_card')->label(__('Twitter kartasi'))->placeholder(__('Avtomatik'))->options(['summary' => __('Kichik rasm'), 'summary_large_image' => __('Katta rasm')]),
                Textarea::make('seo.og_description')->label(__('Ijtimoiy tarmoq matni'))->rows(2)->maxLength(400)->columnSpanFull(),
                MediaSelect::make('seo.og_media_id')->label(__('Ijtimoiy tarmoq rasmi'))->columnSpanFull(),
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
                TextColumn::make('label')->label(__('Sarlavha'))->html()->wrap()->state(function (Entry $r) {
                    $t = $r->translation(Languages::default()) ?? $r->translations->first();
                    $image = $r->media ? '<img src="'.e($r->media->thumb()).'" alt="" loading="lazy">' : generate_icon_html(static::getNavigationIcon())?->toHtml();

                    return new HtmlString('<span class="cms-entry"><span class="cms-tile">'.$image.'</span><span><b>'.e($r->label()).'</b>'
                        .($t ? '<small>'.e(Urls::path($t->setRelation('entry', $r))).'</small>' : '').'</span></span>');
                })
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('translations', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('languages')->label(__('Tillar'))->html()->disabledClick()->state(function (Entry $r) {
                    $html = '';
                    foreach (Languages::options() as $code => $name) {
                        $t = $r->translation($code);
                        $state = ! $t ? 'none' : ($t->isScheduled() ? 'scheduled' : $t->status->value);
                        $title = $name.': '.(! $t ? __('tarjima yo\'q') : ($t->isScheduled() ? __(':value da chiqadi', ['value' => $t->published_at->inSiteTime()->format('d.m.Y H:i')]) : $t->status->getLabel()));
                        $html .= '<a class="cms-lang cms-lang-'.$state.'" title="'.e($title).'" aria-label="'.e($title).'" href="'.e(static::getUrl('edit', ['record' => $r, 'lang' => $code])).'">'.Languages::mark($code).'</a>';
                    }

                    return new HtmlString($html);
                }),
                TextColumn::make('author.name')->label(__('Muallif'))->toggleable(),
                TextColumn::make('updated_at')->label(__('O\'zgargan'))->since()->sortable()->toggleable(),
            ])
            ->filters([
                Filter::make('translation')->schema([
                    Select::make('locale')->label(__('Til'))->native(false)->allowHtml()->options(fn () => Languages::markOptions()),
                    Select::make('status')->label(__('Holat'))->options(['missing' => __('Tarjima yo\'q')] + collect(Status::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()])->all()),
                ])->query(function (Builder $query, array $data) {
                    $match = fn ($q) => $q->when($data['locale'] ?? null, fn ($w, $l) => $w->where('locale', $l))
                        ->when(($data['status'] ?? null) && $data['status'] !== 'missing', fn ($w) => $w->where('status', $data['status']));
                    if (($data['status'] ?? null) === 'missing') {
                        return ($data['locale'] ?? null) ? $query->whereDoesntHave('translations', $match) : $query->has('translations', '<', count(Languages::codes()));
                    }

                    return empty(array_filter($data)) ? $query : $query->whereHas('translations', $match);
                })->indicateUsing(fn (array $data) => array_filter($data) ? Indicator::make(new HtmlString('<span class="cms-flags">'.e(__('Tarjima')).': '.(($data['locale'] ?? null) ? Languages::mark($data['locale']) : '').e(($data['status'] ?? null) === 'missing' ? __('yo\'q') : Status::tryFrom($data['status'] ?? '')?->getLabel()).'</span>')) : null),
                ...(static::type() === EntryType::Post ? [SelectFilter::make('categories')->label(__('Kategoriya'))
                    ->options(fn () => Category::with('translations')->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()]))
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->whereHas('categories', fn ($q) => $q->whereKey($data['value'])) : $query)] : []),
                Filter::make('mine')->label(__('Faqat meniki'))->toggle()->query(fn (Builder $query) => $query->where('user_id', auth()->id())),
                TrashedFilter::make()->label(__('Savat')),
            ])
            ->recordActions([
                EditAction::make()->hidden(fn (Entry $record) => $record->trashed()),
                ActionGroup::make([
                    DeleteAction::make()->using(function (Entry $record) {
                        app(EntryService::class)->delete(auth()->user(), $record);

                        return true;
                    })->modalDescription(fn (Entry $record) => Menus::warning($record, __('Savatga o\'tadi, keyin tiklash mumkin.'))),
                    RestoreAction::make()->using(function (Entry $record) {
                        app(EntryService::class)->untrash(auth()->user(), $record);

                        return true;
                    }),
                    ForceDeleteAction::make()->using(function (Entry $record) {
                        app(EntryService::class)->purge(auth()->user(), $record);

                        return true;
                    }),
                ]),
            ]);
    }
}
