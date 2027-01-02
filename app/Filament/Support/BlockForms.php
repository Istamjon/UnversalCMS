<?php

namespace App\Filament\Support;

use App\Enums\EntryType;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;

class BlockForms
{
    public static function builder(): Builder
    {
        return Builder::make('blocks')->hiddenLabel()->blocks(static::all())
            ->addActionLabel('Blok qo\'shish')->blockPickerColumns(3)->blockPickerWidth('2xl')
            ->collapsible()->cloneable()->reorderableWithButtons()->blockNumbers(false);
    }

    /** @return list<Block> */
    private static function all(): array
    {
        $text = fn (string $n, string $l) => TextInput::make($n)->label($l)->maxLength(255);
        $url = fn (string $n, string $l = 'Havola') => TextInput::make($n)->label($l)->maxLength(500)->placeholder('/sahifa yoki https://...');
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

            return $label.($value !== '' ? ': '.mb_strimwidth($value, 0, 50, '...') : '');
        };

        return [
            Block::make('hero')->label($title('Bosh ekran'))->icon(Heroicon::OutlinedRectangleGroup)->schema([
                $text('title', 'Sarlavha')->required()->columnSpanFull(),
                Textarea::make('text')->label('Matn')->rows(2)->columnSpanFull(),
                $text('button_label', 'Tugma matni'), $url('button_url'),
                $text('second_label', 'Ikkinchi tugma'), $url('second_url'),
                MediaSelect::make('media_id')->label('Rasm')->columnSpanFull(),
            ])->columns(2),
            Block::make('text')->label($title('Matn', 'html'))->icon(Heroicon::OutlinedBars3BottomLeft)->schema([
                RichEditor::make('html')->hiddenLabel()->required()
                    ->toolbarButtons([['bold', 'italic', 'underline', 'strike', 'link'], ['h2', 'h3', 'blockquote', 'bulletList', 'orderedList', 'table'], ['undo', 'redo']]),
            ]),
            Block::make('image')->label($title('Rasm', 'caption'))->icon(Heroicon::OutlinedPhoto)->schema([
                MediaSelect::make('media_id')->label('Rasm')->required(),
                $text('caption', 'Izoh'),
                Toggle::make('wide')->label('Keng ko\'rinish'),
            ]),
            Block::make('gallery')->label('Galereya')->icon(Heroicon::OutlinedSquares2x2)->schema([
                MediaSelect::make('media_ids')->label('Rasmlar')->multiple()->required(),
            ]),
            Block::make('features')->label($title('Afzalliklar'))->icon(Heroicon::OutlinedCheckBadge)->schema([
                $text('title', 'Sarlavha'),
                Repeater::make('items')->label('Bandlar')->addActionLabel('Band qo\'shish')->collapsible()->itemLabel(fn (array $state) => $state['title'] ?? null)->minItems(1)->schema([
                    $text('title', 'Nomi')->required(), $url('url'),
                    Textarea::make('text')->label('Matn')->rows(2)->columnSpanFull(),
                    MediaSelect::make('media_id')->label('Belgi (ixtiyoriy)')->columnSpanFull(),
                ])->columns(2),
            ]),
            Block::make('stats')->label('Raqamlar')->icon(Heroicon::OutlinedChartBar)->schema([
                Repeater::make('items')->hiddenLabel()->addActionLabel('Raqam qo\'shish')->minItems(1)->schema([
                    $text('value', 'Qiymat')->required()->placeholder('12 yil'), $text('label', 'Nima haqida')->required(),
                ])->columns(2),
            ]),
            Block::make('quote')->label($title('Iqtibos', 'text'))->icon(Heroicon::OutlinedChatBubbleBottomCenterText)->schema([
                Textarea::make('text')->label('Iqtibos')->required()->rows(3)->columnSpanFull(),
                $text('author', 'Kim aytgan'), $text('role', 'Lavozimi'),
            ])->columns(2),
            Block::make('faq')->label($title('Savol-javob'))->icon(Heroicon::OutlinedQuestionMarkCircle)->schema([
                $text('title', 'Sarlavha'),
                Repeater::make('items')->label('Savollar')->addActionLabel('Savol qo\'shish')->collapsible()->itemLabel(fn (array $state) => $state['question'] ?? null)->minItems(1)->schema([
                    $text('question', 'Savol')->required(),
                    RichEditor::make('html')->label('Javob')->required()->toolbarButtons([['bold', 'italic', 'link', 'bulletList', 'orderedList']]),
                ]),
            ]),
            Block::make('entries')->label($title('Oxirgi yozuvlar'))->icon(Heroicon::OutlinedNewspaper)->schema([
                $text('title', 'Sarlavha'),
                Select::make('type')->label('Turi')->required()->default('post')->options([
                    EntryType::Post->value => 'Postlar', EntryType::CaseStudy->value => 'Keys-stadilar', EntryType::Vacancy->value => 'Vakansiyalar',
                ]),
                TextInput::make('limit')->label('Nechta')->numeric()->default(3)->minValue(1)->maxValue(12),
            ])->columns(3),
            Block::make('logos')->label($title('Logotiplar'))->icon(Heroicon::OutlinedBuildingOffice2)->schema([
                $text('title', 'Sarlavha'),
                MediaSelect::make('media_ids')->label('Logotiplar')->multiple()->required(),
            ]),
            Block::make('video')->label($title('Video'))->icon(Heroicon::OutlinedPlayCircle)->schema([
                TextInput::make('url')->label('YouTube havolasi')->required()->url(),
                $text('title', 'Video nomi')->required(),
            ])->columns(2),
            Block::make('cta')->label($title('Chaqiriq'))->icon(Heroicon::OutlinedMegaphone)->schema([
                $text('title', 'Sarlavha')->required()->columnSpanFull(),
                Textarea::make('text')->label('Matn')->rows(2)->columnSpanFull(),
                $text('button_label', 'Tugma matni'), $url('button_url'),
            ])->columns(2),
            Block::make('contact_form')->label('Aloqa formasi')->icon(Heroicon::OutlinedEnvelope)->maxItems(1)->schema([
                $text('title', 'Sarlavha'),
                Textarea::make('text')->label('Matn')->rows(2),
            ]),
        ];
    }
}
