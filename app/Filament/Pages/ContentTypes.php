<?php

namespace App\Filament\Pages;

use App\Cms\Content\Fields;
use App\Cms\Languages;
use App\Cms\Settings;
use App\Enums\EntryType;
use App\Filament\Support\InLanguage;
use App\Filament\Support\SettingsPage;
use BackedEnum;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/** Qo'shimcha bo'limlarni yoqish va har turga o'z maydonlarini qo'shish. Qoidalar App\Cms\Content\Fields ichida. */
class ContentTypes extends SettingsPage
{
    protected static ?string $slug = 'content-types';

    protected static ?string $title = 'Kontent turlari';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Sozlamalar';

    protected static ?int $navigationSort = 2;

    public function getSubheading(): string|Htmlable|null
    {
        return __('Qo\'shimcha bo\'limlar va yozuvlarning o\'z maydonlari.');
    }

    protected function load(): array
    {
        return [
            'on' => collect(EntryType::cases())->filter(fn (EntryType $t) => $t->isOptional())->mapWithKeys(fn (EntryType $t) => [$t->value => $t->enabled()])->all(),
            ...collect(EntryType::cases())->mapWithKeys(fn (EntryType $t) => [$t->value => Fields::custom($t)])->all(),
        ];
    }

    protected function store(array $data): void
    {
        Settings::put(['content.types' => array_keys(array_filter((array) ($data['on'] ?? [])))]);
        foreach (EntryType::cases() as $type) {
            // O'chirilgan bo'limning maydonlari formada yo'q, ular bazada turaveradi
            if (array_key_exists($type->value, $data)) {
                Fields::define($type, (array) $data[$type->value]);
            }
        }
    }

    public function form(Schema $schema): Schema
    {
        $about = [
            EntryType::CaseStudy->value => __('Bajarilgan loyihalar: mijoz, soha, yil, natija. Saytda /cases manzilida.'),
            EntryType::Job->value => __('Maosh, muddat va ariza formasi bilan, Google vakansiyalar belgisi qo\'yiladi. Saytda /careers manzilida.'),
        ];

        return $schema->statePath('data')->components([
            Section::make(__('Qo\'shimcha bo\'limlar'))->description(__('O\'chirilsa, yozuvlari saqlanadi, lekin panelda va saytda ko\'rinmaydi.'))->columns(['default' => 1, 'md' => 2])->schema(
                array_values(array_map(fn (EntryType $type) => Toggle::make('on.'.$type->value)->label($type->plural())->helperText($about[$type->value])->live(), array_filter(EntryType::cases(), fn (EntryType $t) => $t->isOptional())))),
            Section::make(__('Maydonlar'))->description(__('Muharrirda matn ostida chiqadi, saytda nomi va qiymati ko\'rsatiladi.'))->schema([Tabs::make()->persistTabInQueryString()->tabs(array_map(fn (EntryType $type) => Tab::make($type->plural())->id($type->value)->visible(fn (Get $get) => ! $type->isOptional() || $get('on.'.$type->value))->schema([
                ...(Fields::builtin($type) ? [Text::make(__('Tayyor maydonlari: :value.', ['value' => implode(', ', array_map(fn (array $f) => mb_strtolower(Fields::label($f, app()->getLocale())), Fields::builtin($type)))]))] : []),
                Repeater::make($type->value)->hiddenLabel()->defaultItems(0)->collapsible()->addActionLabel(__('Maydon qo\'shish'))
                    ->itemLabel(fn (array $state) => collect($state['label'] ?? [])->first(fn ($v) => filled($v)) ?: __('Yangi maydon'))
                    ->columns(['default' => 1, 'md' => 2])->schema([
                        Hidden::make('key'),
                        InLanguage::fieldset(__('Nomi'), fn (string $code) => TextInput::make('label.'.$code)->maxLength(80)->required($code === Languages::default()))->columns(3),
                        Select::make('type')->label(__('Turi'))->required()->default('text')->selectablePlaceholder(false)->live()->options([
                            'text' => __('Qisqa matn'), 'textarea' => __('Uzun matn'), 'number' => __('Raqam'), 'date' => __('Sana'), 'url' => __('Havola'),
                            'toggle' => __('Ha yoki yo\'q'), 'select' => __('Ro\'yxatdan tanlash'), 'media' => __('Rasm yoki fayl'),
                        ]),
                        TagsInput::make('options')->label(__('Variantlar'))->placeholder(__('Yozib, Enter bosing'))->splitKeys([','])->reorderable()->nestedRecursiveRules(['max:120'])
                            ->required()->visible(fn (Get $get) => $get('type') === 'select'),
                        Toggle::make('translatable')->label(__('Har tilda alohida yoziladi'))->visible(fn (Get $get) => in_array($get('type'), ['text', 'textarea', 'url'], true)),
                        Toggle::make('show')->label(__('Saytda ko\'rinadi'))->default(true)->helperText(__('O\'chirilsa, faqat API orqali beriladi.')),
                    ]),
                Text::make(__('Maydonni o\'chirsangiz, yozuvlardagi qiymati saytda ko\'rinmaydi.')),
            ]), EntryType::cases()))]),
        ]);
    }
}
