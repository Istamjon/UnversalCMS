<?php

namespace App\Filament\Pages;

use App\Cms\Languages;
use App\Cms\Theme\Widgets;
use App\Filament\Support\InLanguage;
use App\Filament\Support\MediaSelect;
use App\Filament\Support\SettingsPage;
use BackedEnum;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use UnitEnum;

/** Temadagi joylarga vidjet qo'yish. Joylarni tema belgilaydi, qoidalar App\Cms\Theme\Widgets ichida. */
class WidgetAreas extends SettingsPage
{
    protected static string $ability = 'structure.manage';

    protected static ?string $slug = 'widgets';

    protected static ?string $title = 'Vidjetlar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Ko\'rinish';

    protected static ?int $navigationSort = 3;

    public function getSubheading(): string
    {
        return __('Sayt oxiri va yon ustundagi kichik bo\'limlar. Tartibini strelka yoki surish bilan o\'zgartiring.');
    }

    protected function load(): array
    {
        return collect(Widgets::areas())->map(fn ($name, $area) => Widgets::in((string) $area))->all();
    }

    protected function store(array $data): void
    {
        Widgets::save($data);
    }

    public function form(Schema $schema): Schema
    {
        $areas = Widgets::areas();

        return $schema->statePath('data')->columns(['default' => 1, 'xl' => 2])->components($areas ? array_map(fn (string $name, string $area) => Section::make($name)->compact()->schema([
            Builder::make($area)->label($name)->hiddenLabel()->blocks(static::blocks())->blockNumbers(false)->collapsible()->collapsed()->reorderableWithButtons()->cloneable()
                ->addActionLabel(__('Vidjet qo\'shish'))->blockPickerColumns(2)->maxItems(20),
        ]), array_values($areas), array_keys($areas)) : [Text::make(__('Faol temada vidjet joylari yo\'q.'))]);
    }

    /** @return list<Block> */
    private static function blocks(): array
    {
        $title = fn (?string $help = null) => InLanguage::fieldset(__('Sarlavha'), fn (string $code) => TextInput::make('title.'.$code)->maxLength(120)->placeholder($help ? __($help, [], $code) : null));
        // Yig'ilgan holatda ham qaysi vidjet ekani ko'rinsin
        $block = fn (string $type, string $label, Heroicon $icon, array $schema) => Block::make($type)->icon($icon)->schema($schema)
            ->label(fn (?array $state) => $label.(($name = static::name($state)) !== '' ? ': '.$name : ''));
        $url = fn (string $name) => TextInput::make($name)->label(__('Havola'))->maxLength(500)->placeholder(__('/sahifa yoki https://...'));

        return [
            $block('text', __('Matn'), Heroicon::OutlinedDocumentText, [
                $title(),
                InLanguage::fieldset(__('Matn'), fn (string $code) => RichEditor::make('html.'.$code)->toolbarButtons([['bold', 'italic', 'link', 'bulletList', 'orderedList']]))->columns(1),
            ]),
            $block('links', __('Havolalar'), Heroicon::OutlinedLink, [
                $title(),
                Repeater::make('items')->label(__('Havolalar'))->addActionLabel(__('Havola qo\'shish'))->collapsible()->reorderableWithButtons()->maxItems(30)->defaultItems(1)
                    ->itemLabel(fn (array $state) => static::name(['title' => $state['label'] ?? []]) ?: null)->schema([
                        InLanguage::fieldset(__('Matni'), fn (string $code) => TextInput::make('label.'.$code)->maxLength(120)->required($code === Languages::default())),
                        $url('url')->required(), Toggle::make('new_tab')->label(__('Yangi oynada ochish')),
                    ]),
            ]),
            $block('posts', __('Oxirgi postlar'), Heroicon::OutlinedNewspaper, [
                $title('site.types.post'), TextInput::make('limit')->label(__('Nechta'))->integer()->default(5)->minValue(1)->maxValue(12)->required(),
            ]),
            $block('categories', __('Kategoriyalar'), Heroicon::OutlinedTag, [$title('site.categories'), Text::make(__('Posti bor kategoriyalar o\'zi chiqadi.'))]),
            $block('contacts', __('Aloqa ma\'lumotlari'), Heroicon::OutlinedPhone, [$title('site.contacts'), Text::make(__('Telefon, email va manzil Sozlamalar, Umumiy, Aloqa bo\'limidan olinadi.'))]),
            $block('image', __('Rasm'), Heroicon::OutlinedPhoto, [$title(), MediaSelect::make('media_id')->label(__('Rasm'))->required(), $url('url')]),
        ];
    }

    private static function name(?array $state): string
    {
        $titles = array_filter((array) ($state['title'] ?? []), 'is_string');

        return Str::limit(trim(($titles[Languages::default()] ?? '') ?: (string) (array_values(array_filter($titles))[0] ?? '')), 40);
    }
}
