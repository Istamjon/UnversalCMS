<?php

namespace App\Filament\Support;

use App\Cms\Content\MapEmbed;
use App\Cms\Content\StyleSanitizer;
use App\Cms\Languages;
use App\Models\Form;
use App\Models\Media;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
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
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class BlockForms
{
    public static function builder(): Builder
    {
        return Builder::make('blocks')->hiddenLabel()->default(static::blank())->blocks(static::all())
            ->addActionLabel(__('Blok qo\'shish'))->blockPickerColumns(2)->blockPickerWidth('md')->addActionAlignment('start')
            ->collapsible()->cloneable()->reorderableWithButtons()->blockNumbers(false)->blockIcons()
            ->addAction(fn (Action $action) => $action->icon(Heroicon::OutlinedPlusCircle))
            ->addBetweenAction(fn (Action $action) => $action->label(__('Shu yerga blok qo\'shish'))->icon(Heroicon::Plus)->iconButton())
            ->cloneAction(fn (Action $action) => $action->icon(Heroicon::OutlinedDocumentDuplicate))
            ->deleteAction(fn (Action $action) => $action->icon(Heroicon::OutlinedTrash)->color('gray'))
            ->reorderAction(fn (Action $action) => $action->icon(Heroicon::Bars2))
            ->registerActions([static::splitAction()]);
    }

    /** Yangi yozuv bo'sh matn bilan ochiladi, darhol yozish mumkin. @return list<array<string, mixed>> */
    public static function blank(): array
    {
        return [['type' => 'text', 'data' => ['html' => null]]];
    }

    /**
     * Matn ichidagi bo'sh satrga blok qo'shadi: matn bloki shu satrda ikkiga bo'linadi.
     * Argumentlar: item (matn blokining kaliti), index (bo'sh satr tartib raqami), block (yangi blok turi).
     */
    private static function splitAction(): Action
    {
        return Action::make('split')->action(function (array $arguments, Builder $component, $livewire) {
            $state = $component->getRawState() ?? [];
            $key = (string) ($arguments['item'] ?? '');
            $type = (string) ($arguments['block'] ?? '');
            $allowed = array_map(fn (Block $block) => $block->getName(), $component->getBlockPickerBlocks());
            $nodes = $state[$key]['data']['html']['content'] ?? null;
            if (! $component->isAddable() || ($state[$key]['type'] ?? '') !== 'text' || ! is_array($nodes)) {
                return;
            }
            if (! in_array($type, $allowed, true)) {
                Notification::make()->warning()->title(__('Bu blok sahifada bitta bo\'ladi'))->send();

                return;
            }

            $index = min(max((int) ($arguments['index'] ?? 0), 0), count($nodes));
            $isBlank = fn (array $node) => ($node['type'] ?? '') === 'paragraph' && empty($node['content']);
            $before = array_slice($nodes, 0, $index);
            $after = array_slice($nodes, $index);
            if ($after && $isBlank($after[0])) {
                array_shift($after);
            }

            $new = (string) Str::uuid();
            $items = [];
            foreach ($state as $k => $item) {
                if ((string) $k !== $key) {
                    $items[$k] = $item;

                    continue;
                }
                // Ikkala bo'lak yangi kalit oladi, shunda brauzerdagi muharrirlar eski matnni ushlab qolmaydi.
                foreach ([$before, null, $after] as $part) {
                    if ($part === null) {
                        $items[$new] = ['type' => $type, 'data' => []];
                    } elseif (array_filter($part, fn (array $node) => ! $isBlank($node))) {
                        $items[(string) Str::uuid()] = ['type' => 'text', 'data' => ['html' => ['type' => 'doc', 'content' => $part]]];
                    }
                }
            }

            $component->rawState($items);
            $component->getChildSchema($new)->fill();
            $component->collapsed(false, shouldMakeComponentCollapsible: false);
            $component->callAfterStateUpdated();
            $livewire->dispatch('cms-block-added', key: $new);
        });
    }

    /** Bo'sh satrdagi "+" menyusi uchun ro'yxat. @return list<array{name: string, label: string, icon: mixed}> */
    public static function insertable(): array
    {
        return array_values(array_map(
            fn (Block $block) => ['name' => $block->getName(), 'label' => $block->getLabel(), 'icon' => $block->getIcon()],
            array_filter(static::all(), fn (Block $block) => $block->getName() !== 'text'),
        ));
    }

    /** To'liq matn muharriri. Rasm media kutubxonasidan olinadi, alohida fayl yuklanmaydi. */
    private static function editor(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->textColors(array_map(fn (array $color) => TextColor::make(__($color[0]), ...array_slice($color, 1)), StyleSanitizer::COLORS))->customTextColors()
            ->tools([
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
                    ->action(function (array $arguments, array $data, RichEditor $component, $livewire) {
                        $media = Media::find($data['media_id'] ?? null);
                        if ($media?->isImage()) {
                            $component->runCommands([EditorCommand::make('insertContent', [[
                                'type' => 'image', 'attrs' => ['src' => $media->url(), 'alt' => trim((string) ($data['alt'] ?? '')) ?: $media->altFor($livewire->lang ?? Languages::default())],
                            ]])], $arguments['editorSelection'] ?? null);
                        }
                    }),
            ])
            ->toolbarButtons([
                ['undo', 'redo'],
                [ToolbarButtonGroup::make(__('Matn turi'), ['paragraph', 'h2', 'h3', 'h4', 'h5', 'h6'])->textualButtons()],
                ['bold', 'italic', 'underline', 'textColor', 'clearFormatting'],
                ['bulletList', 'orderedList', 'blockquote', 'horizontalRule'],
                ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                ['link', 'media', 'video', 'table'],
                ['source', 'fullscreen'],
            ]);
    }

    /** @return list<Block> */
    private static function all(): array
    {
        $text = fn (string $n, string $l) => TextInput::make($n)->label($l)->maxLength(255);
        $url = fn (string $n, ?string $l = null) => TextInput::make($n)->label($l ?? __('Havola'))->maxLength(500)->placeholder(__('/sahifa yoki https://...'));
        $title = fn (string $label, string $key = 'title') => function (?array $state) use ($label, $key) {
            $value = $state[$key] ?? '';
            if (is_array($value)) { // Matn muharriri ochiq turganda holat hujjat daraxti bo'ladi
                $words = [];
                array_walk_recursive($value, function ($v, $k) use (&$words) {
                    if ($k === 'text') {
                        $words[] = $v;
                    }
                });
                $value = implode(' ', $words);
            }
            $value = trim(strip_tags((string) $value));

            return $value === '' ? $label : new HtmlString(e($label).' <span class="cms-block-note">'.e(mb_strimwidth($value, 0, 60, '...')).'</span>');
        };

        return [
            Block::make('hero')->label($title(__('Bosh ekran')))->icon(Heroicon::OutlinedRectangleGroup)->schema([
                $text('title', __('Sarlavha'))->required()->columnSpanFull(),
                Textarea::make('text')->label(__('Matn'))->rows(2)->columnSpanFull(),
                $text('button_label', __('Tugma matni')), $url('button_url'),
                $text('second_label', __('Ikkinchi tugma')), $url('second_url'),
                MediaSelect::make('media_id')->label(__('Rasm'))->columnSpanFull(),
            ])->columns(2),
            Block::make('text')->label($title(__('Matn'), 'html'))->icon(Heroicon::OutlinedBars3BottomLeft)->schema([
                static::editor('html')->label(__('Matn'))->hiddenLabel()->placeholder(__('Matnni shu yerga yozing')),
            ])->extraAttributes(['class' => 'cms-text-block']),
            Block::make('image')->label($title(__('Rasm'), 'caption'))->icon(Heroicon::OutlinedPhoto)->schema([
                MediaSelect::make('media_id')->label(__('Rasm'))->required(),
                $text('caption', __('Izoh')),
                Toggle::make('wide')->label(__('Keng ko\'rinish')),
            ]),
            Block::make('gallery')->label(__('Galereya'))->icon(Heroicon::OutlinedSquares2x2)->schema([
                MediaSelect::make('media_ids')->label(__('Rasmlar'))->multiple()->required(),
            ]),
            Block::make('features')->label($title(__('Afzalliklar')))->icon(Heroicon::OutlinedCheckBadge)->schema([
                $text('title', __('Sarlavha')),
                Repeater::make('items')->label(__('Bandlar'))->addActionLabel(__('Band qo\'shish'))->collapsible()->itemLabel(fn (array $state) => $state['title'] ?? null)->minItems(1)->schema([
                    $text('title', __('Nomi'))->required(), $url('url'),
                    Textarea::make('text')->label(__('Matn'))->rows(2)->columnSpanFull(),
                    MediaSelect::make('media_id')->label(__('Belgi (ixtiyoriy)'))->columnSpanFull(),
                ])->columns(2),
            ]),
            Block::make('stats')->label(__('Raqamlar'))->icon(Heroicon::OutlinedChartBar)->schema([
                Repeater::make('items')->hiddenLabel()->addActionLabel(__('Raqam qo\'shish'))->minItems(1)->schema([
                    $text('value', __('Qiymat'))->required()->placeholder('12 yil'), $text('label', __('Nima haqida'))->required(),
                ])->columns(2),
            ]),
            Block::make('quote')->label($title(__('Iqtibos'), 'text'))->icon(Heroicon::OutlinedChatBubbleBottomCenterText)->schema([
                Textarea::make('text')->label(__('Iqtibos'))->required()->rows(3)->columnSpanFull(),
                $text('author', __('Kim aytgan')), $text('role', __('Lavozimi')),
            ])->columns(2),
            Block::make('faq')->label($title(__('Savol-javob')))->icon(Heroicon::OutlinedQuestionMarkCircle)->schema([
                $text('title', __('Sarlavha')),
                Repeater::make('items')->label(__('Savollar'))->addActionLabel(__('Savol qo\'shish'))->collapsible()->itemLabel(fn (array $state) => $state['question'] ?? null)->minItems(1)->schema([
                    $text('question', __('Savol'))->required(),
                    RichEditor::make('html')->label(__('Javob'))->required()->toolbarButtons([['bold', 'italic', 'link', 'bulletList', 'orderedList']]),
                ]),
            ]),
            Block::make('entries')->label($title(__('Oxirgi postlar')))->icon(Heroicon::OutlinedNewspaper)->schema([
                $text('title', __('Sarlavha')),
                TextInput::make('limit')->label(__('Nechta'))->numeric()->default(3)->minValue(1)->maxValue(12),
            ])->columns(2),
            Block::make('logos')->label($title(__('Logotiplar')))->icon(Heroicon::OutlinedBuildingOffice2)->schema([
                $text('title', __('Sarlavha')),
                MediaSelect::make('media_ids')->label(__('Logotiplar'))->multiple()->required(),
            ]),
            Block::make('video')->label($title(__('Video')))->icon(Heroicon::OutlinedPlayCircle)->schema([
                TextInput::make('url')->label(__('YouTube havolasi'))->required()->url(),
                $text('title', __('Video nomi'))->required(),
            ])->columns(2),
            Block::make('map')->label($title(__('Xarita')))->icon(Heroicon::OutlinedMapPin)->schema([
                TextInput::make('url')->label(__('Xarita havolasi yoki kodi'))->required()->maxLength(3000)->columnSpanFull()
                    ->helperText(__('Google yoki Yandex xaritada "Ulashish", keyin "Xaritani joylash" kodini qo\'ying.'))
                    ->dehydrateStateUsing(fn (?string $state) => MapEmbed::url($state))
                    ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail) {
                        MapEmbed::url((string) $value) || $fail(__('Bu xarita kodi emas. Google, Yandex yoki OpenStreetMap kodini qo\'ying.'));
                    }),
                $text('title', __('Sarlavha'))->columnSpanFull(),
            ])->columns(2),
            Block::make('cta')->label($title(__('Chaqiriq')))->icon(Heroicon::OutlinedMegaphone)->schema([
                $text('title', __('Sarlavha'))->required()->columnSpanFull(),
                Textarea::make('text')->label(__('Matn'))->rows(2)->columnSpanFull(),
                $text('button_label', __('Tugma matni')), $url('button_url'),
            ])->columns(2),
            Block::make('contact_form')->label(__('Aloqa formasi'))->icon(Heroicon::OutlinedEnvelope)->maxItems(1)->schema([
                Select::make('form_id')->label(__('Forma'))->options(fn () => Form::orderBy('id')->pluck('name', 'id'))->placeholder(fn () => Form::pick(null)?->name)
                    ->helperText(__('Formalar bo\'limida tuziladi.')),
                $text('title', __('Sarlavha')),
                Textarea::make('text')->label(__('Matn'))->rows(2),
                Toggle::make('wide')->label(__('Forma matn ostida, to\'liq kenglikda')),
            ]),
        ];
    }
}
