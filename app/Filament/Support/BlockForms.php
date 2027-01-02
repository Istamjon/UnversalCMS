<?php

namespace App\Filament\Support;

use App\Cms\Content\MapEmbed;
use App\Cms\Content\StyleSanitizer;
use App\Cms\Languages;
use App\Models\Form;
use App\Models\Media;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

class BlockForms
{
    /** @return array{label: string, icon: mixed, schema: list<Component>}|null */
    private static function find(string $type): ?array
    {
        return static::all()[$type] ?? null;
    }

    public static function has(string $type): bool
    {
        return static::find($type) !== null;
    }

    /** Sahifada faqat bitta bo'ladigan blok: ikkita bir xil forma bir-birining maydonlarini chalkashtiradi. */
    public static function isSingle(string $type): bool
    {
        return $type === 'contact_form';
    }

    public static function label(string $type): string
    {
        return static::find($type)['label'] ?? $type;
    }

    /** @return list<Component> */
    public static function schema(string $type): array
    {
        return static::find($type)['schema'] ?? [];
    }

    /** "Blok" tugmasi va bo'sh satrdagi "+" menyusi uchun ro'yxat. @return list<array{name: string, label: string, icon: mixed}> */
    public static function insertable(): array
    {
        $blocks = static::all();

        return array_map(fn (string $name) => ['name' => $name, 'label' => $blocks[$name]['label'], 'icon' => $blocks[$name]['icon']], array_keys($blocks));
    }

    /** Yozuvning butun matni: satrlar va bloklar bitta muharrirda. Rasm media kutubxonasidan olinadi, alohida fayl yuklanmaydi. */
    public static function editor(): BlockEditor
    {
        return BlockEditor::make('blocks')->label(__('Matn'))->hiddenLabel()->placeholder(__('Matnni shu yerga yozing'))->extraAttributes(['class' => 'cms-text-block'])->stickyToolbar()
            ->textColors(array_map(fn (array $color) => TextColor::make(__($color[0]), ...array_slice($color, 1)), StyleSanitizer::COLORS))->customTextColors()
            ->tools([
                RichEditorTool::make('blocks')->label(__('Blok'))->hiddenLabel(false)->icon(Heroicon::OutlinedPlusCircle)
                    ->jsHandler('cmsEditor.menu($el)')->activeStyling(false)->extraAttributes(['aria-haspopup' => 'menu']),
                RichEditorTool::make('textColor')->label(__('Matn rangi'))->icon(static::colorIcon('M6.3 12.5 10 3l3.7 9.5M7.6 9.2h4.8'))
                    ->jsHandler("cmsEditor.color(\$el, 'text')")->extraAttributes(['aria-haspopup' => 'dialog']),
                RichEditorTool::make('highlight')->label(__('Matn foni'))->icon(static::colorIcon('m8 11 5.5-8 3 2-5.5 8H8zM8 11l-2.5 2H11'))
                    ->jsHandler("cmsEditor.color(\$el, 'back')")->extraAttributes(['aria-haspopup' => 'dialog']),
                RichEditorTool::make('blockquote')->label(__('Iqtibos'))->toggle()->jsHandler('$getEditor()?.chain().focus().toggleBlockquote().run()')
                    ->icon(new HtmlString('<svg class="fi-icon fi-size-md" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 5.5h5.5v5.2c0 2.6-1.5 4.2-4.3 4.8l-.5-1.4c1.4-.4 2.2-1.2 2.3-2.4H3zm8.5 0H17v5.2c0 2.6-1.5 4.2-4.3 4.8l-.5-1.4c1.4-.4 2.2-1.2 2.3-2.4h-3z"/></svg>')),
                RichEditorTool::make('media')->label(__('Rasm'))->icon(Heroicon::OutlinedPhoto)->action('media'),
                RichEditorTool::make('video')->label(__('Video'))->icon(Heroicon::OutlinedPlayCircle)
                    ->jsHandler("cmsEditor.insert(\$el, 'video')")->activeStyling(false),
                RichEditorTool::make('source')->label(__('HTML kodi'))->icon(Heroicon::OutlinedCodeBracketSquare)
                    ->jsHandler('cmsEditor.source($el)')->activeStyling(false),
                RichEditorTool::make('fullscreen')->label(__('To\'liq ekran'))->icon(Heroicon::OutlinedArrowsPointingOut)
                    ->jsHandler('cmsEditor.fullscreen($el)')->activeStyling(false),
            ])
            ->registerActions([
                MediaSelect::window(Action::make('media'))->modalSubmitActionLabel(__('Qo\'yish'))
                    ->schema([
                        ...MediaSelect::browser('media_id', required: true),
                        TextInput::make('alt')->label(__('Rasm tavsifi (alt)'))->maxLength(255)->helperText(__('Bo\'sh bo\'lsa, Media bo\'limidagi matn olinadi.')),
                    ])
                    ->action(function (array $arguments, array $data, BlockEditor $component, $livewire) {
                        $media = Media::find($data['media_id'] ?? null);
                        if ($media?->isImage()) {
                            $component->runCommands([EditorCommand::make('insertContent', [[
                                'type' => 'image', 'attrs' => ['src' => $media->url(), 'alt' => trim((string) ($data['alt'] ?? '')) ?: $media->altFor($livewire->lang ?? Languages::default())],
                            ]])], $arguments['editorSelection'] ?? null);
                        }
                    }),
            ])
            ->toolbarButtons([
                ['blocks'],
                ['undo', 'redo'],
                [ToolbarButtonGroup::make(__('Matn turi'), ['paragraph', 'h2', 'h3', 'h4', 'h5', 'h6'])->textualButtons()],
                ['bold', 'italic', 'underline', 'textColor', 'highlight', 'clearFormatting'],
                ['bulletList', 'orderedList', 'blockquote', 'horizontalRule'],
                ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                ['link', 'media', 'video', 'table'],
                ['source', 'fullscreen'],
            ]);
    }

    /** @return array<string, array{label: string, icon: mixed, schema: list<Component>}> */
    private static function all(): array
    {
        $text = fn (string $n, string $l) => TextInput::make($n)->label($l)->maxLength(255);
        $url = fn (string $n, ?string $l = null) => TextInput::make($n)->label($l ?? __('Havola'))->maxLength(500)->placeholder(__('/sahifa yoki https://...'));

        return [
            'hero' => ['label' => __('Bosh ekran'), 'icon' => Heroicon::OutlinedRectangleGroup, 'schema' => [Grid::make(['default' => 1, 'sm' => 2])->schema([
                $text('title', __('Sarlavha'))->required()->columnSpanFull(),
                Textarea::make('text')->label(__('Matn'))->rows(2)->columnSpanFull(),
                $text('button_label', __('Tugma matni')), $url('button_url'),
                $text('second_label', __('Ikkinchi tugma')), $url('second_url'),
                MediaSelect::make('media_id')->label(__('Rasm'))->columnSpanFull(),
            ])]],
            'image' => ['label' => __('Rasm'), 'icon' => Heroicon::OutlinedPhoto, 'schema' => [
                MediaSelect::make('media_id')->label(__('Rasm'))->required(),
                $text('caption', __('Izoh')),
                Toggle::make('wide')->label(__('Keng ko\'rinish')),
            ]],
            'gallery' => ['label' => __('Galereya'), 'icon' => Heroicon::OutlinedSquares2x2, 'schema' => [
                MediaSelect::make('media_ids')->label(__('Rasmlar'))->multiple()->required(),
            ]],
            'features' => ['label' => __('Afzalliklar'), 'icon' => Heroicon::OutlinedCheckBadge, 'schema' => [
                $text('title', __('Sarlavha')),
                Repeater::make('items')->label(__('Bandlar'))->addActionLabel(__('Band qo\'shish'))->collapsible()->itemLabel(fn (array $state) => $state['title'] ?? null)->minItems(1)->schema([
                    $text('title', __('Nomi'))->required(), $url('url'),
                    Textarea::make('text')->label(__('Matn'))->rows(2)->columnSpanFull(),
                    MediaSelect::make('media_id')->label(__('Belgi (ixtiyoriy)'))->columnSpanFull(),
                ])->columns(2),
            ]],
            'stats' => ['label' => __('Raqamlar'), 'icon' => Heroicon::OutlinedChartBar, 'schema' => [
                Repeater::make('items')->hiddenLabel()->addActionLabel(__('Raqam qo\'shish'))->minItems(1)->schema([
                    $text('value', __('Qiymat'))->required()->placeholder('12 yil'), $text('label', __('Nima haqida'))->required(),
                ])->columns(2),
            ]],
            'quote' => ['label' => __('Iqtibos'), 'icon' => Heroicon::OutlinedChatBubbleBottomCenterText, 'schema' => [Grid::make(['default' => 1, 'sm' => 2])->schema([
                Textarea::make('text')->label(__('Iqtibos'))->required()->rows(3)->columnSpanFull(),
                $text('author', __('Kim aytgan')), $text('role', __('Lavozimi')),
            ])]],
            'faq' => ['label' => __('Savol-javob'), 'icon' => Heroicon::OutlinedQuestionMarkCircle, 'schema' => [
                $text('title', __('Sarlavha')),
                Repeater::make('items')->label(__('Savollar'))->addActionLabel(__('Savol qo\'shish'))->collapsible()->itemLabel(fn (array $state) => $state['question'] ?? null)->minItems(1)->schema([
                    $text('question', __('Savol'))->required(),
                    RichEditor::make('html')->label(__('Javob'))->required()->toolbarButtons([['bold', 'italic', 'link', 'bulletList', 'orderedList']]),
                ]),
            ]],
            'entries' => ['label' => __('Oxirgi yozuvlar'), 'icon' => Heroicon::OutlinedNewspaper, 'schema' => [Grid::make(['default' => 1, 'sm' => 2])->schema([
                $text('title', __('Sarlavha'))->columnSpanFull(),
                Select::make('type')->label(__('Turi'))->selectablePlaceholder(false)->default('post')->afterStateHydrated(fn (Select $component, $state) => $state ?: $component->state('post'))
                    ->options(fn () => collect(EntryType::active())->filter(fn (EntryType $t) => $t->hasArchive())->mapWithKeys(fn (EntryType $t) => [$t->value => $t->plural()])),
                TextInput::make('limit')->label(__('Nechta'))->numeric()->default(3)->minValue(1)->maxValue(12),
            ])]],
            'logos' => ['label' => __('Logotiplar'), 'icon' => Heroicon::OutlinedBuildingOffice2, 'schema' => [
                $text('title', __('Sarlavha')),
                MediaSelect::make('media_ids')->label(__('Logotiplar'))->multiple()->required(),
            ]],
            'video' => ['label' => __('Video'), 'icon' => Heroicon::OutlinedPlayCircle, 'schema' => [Grid::make(['default' => 1, 'sm' => 2])->schema([
                TextInput::make('url')->label(__('YouTube havolasi'))->required()->url(),
                $text('title', __('Video nomi'))->required(),
            ])]],
            'map' => ['label' => __('Xarita'), 'icon' => Heroicon::OutlinedMapPin, 'schema' => [Grid::make(['default' => 1, 'sm' => 2])->schema([
                TextInput::make('url')->label(__('Xarita havolasi yoki kodi'))->required()->maxLength(3000)->columnSpanFull()
                    ->helperText(__('Google yoki Yandex xaritada "Ulashish", keyin "Xaritani joylash" kodini qo\'ying.'))
                    ->dehydrateStateUsing(fn (?string $state) => MapEmbed::url($state))
                    ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail) {
                        MapEmbed::url((string) $value) || $fail(__('Bu xarita kodi emas. Google, Yandex yoki OpenStreetMap kodini qo\'ying.'));
                    }),
                $text('title', __('Sarlavha'))->columnSpanFull(),
            ])]],
            'cta' => ['label' => __('Chaqiriq'), 'icon' => Heroicon::OutlinedMegaphone, 'schema' => [Grid::make(['default' => 1, 'sm' => 2])->schema([
                $text('title', __('Sarlavha'))->required()->columnSpanFull(),
                Textarea::make('text')->label(__('Matn'))->rows(2)->columnSpanFull(),
                $text('button_label', __('Tugma matni')), $url('button_url'),
            ])]],
            'contact_form' => ['label' => __('Aloqa formasi'), 'icon' => Heroicon::OutlinedEnvelope, 'schema' => [
                Select::make('form_id')->label(__('Forma'))->options(fn () => Form::orderBy('id')->pluck('name', 'id'))->placeholder(fn () => Form::pick(null)?->name)
                    ->helperText(__('Formalar bo\'limida tuziladi.')),
                $text('title', __('Sarlavha')),
                Textarea::make('text')->label(__('Matn'))->rows(2),
                Toggle::make('wide')->label(__('Forma matn ostida, to\'liq kenglikda')),
            ]],
        ];
    }

    /** Harf yoki marker, ostida tanlangan rang chizig'i. */
    private static function colorIcon(string $path): HtmlString
    {
        return new HtmlString('<svg class="fi-icon fi-size-md" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$path.'"/><path class="cms-color-bar" d="M4 17h12" stroke-width="3"/></svg>');
    }
}
