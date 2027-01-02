<?php

namespace App\Filament\Resources\Redirects;

use App\Cms\Content\Urls;
use App\Cms\Seo\RedirectService;
use App\Filament\Support\PanelDefaults;
use App\Filament\Support\TranslatedResource;
use App\Models\Redirect;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class RedirectResource extends Resource
{
    use TranslatedResource;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = Redirect::class;

    protected static ?string $slug = 'redirects';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static string|UnitEnum|null $navigationGroup = 'Sozlamalar';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'redirect';

    protected static ?string $pluralModelLabel = 'Redirectlar';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('from_path')->label(__('Eski manzil'))->required()->maxLength(500)->placeholder('/eski-sahifa')
                ->rules([fn (?Redirect $record) => function (string $attribute, $value, $fail) use ($record) {
                    $path = RedirectService::normalize((string) $value);
                    if ($path === '/' || Urls::find($path)) {
                        $fail(__('Bu manzilda sahifa bor.'));
                    } elseif (preg_match('~^/(admin|api|livewire)~', $path)) {
                        $fail(__('Tizim manzilini yo\'naltirib bo\'lmaydi.'));
                    } elseif (Redirect::where('from_hash', sha1($path))->when($record, fn ($q) => $q->whereKeyNot($record->id))->exists()) {
                        $fail(__('Bu manzil uchun redirect bor.'));
                    }
                }]),
            TextInput::make('to_url')->label(__('Yangi manzil'))->required()->maxLength(1000)->placeholder(__('/yangi-sahifa yoki https://...'))
                ->rules([fn (Get $get) => function (string $attribute, $value, $fail) use ($get) {
                    if (! preg_match('~^(https?://|/(?!/))~', (string) $value)) {
                        $fail(__('/ yoki https:// bilan boshlansin.'));
                    } elseif (str_starts_with($value, '/')) {
                        // Halqani topish: yo'l yana boshlang'ich manzilga qaytmasligi kerak
                        $from = RedirectService::normalize((string) $get('from_path'));
                        $to = RedirectService::normalize($value);
                        for ($i = 0; $i < 20 && $to !== $from; $i++) {
                            $next = RedirectService::match($to)['to'] ?? null;
                            if (! $next || ! str_starts_with($next, '/')) {
                                return;
                            }
                            $to = RedirectService::normalize($next);
                        }
                        $fail(__('Redirect halqaga tushadi.'));
                    }
                }]),
            Select::make('code')->label(__('Turi'))->options([301 => __('301, doimiy'), 302 => __('302, vaqtincha')])->default(301)->required()->selectablePlaceholder(false),
            Toggle::make('is_active')->label(__('Yoqilgan'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('from_path')->label(__('Eski manzil'))->searchable()->wrap(),
            TextColumn::make('to_url')->label(__('Yangi manzil'))->searchable()->wrap(),
            TextColumn::make('code')->label(__('Kod'))->badge(),
            TextColumn::make('source')->label(__('Manba'))->state(fn (Redirect $r) => $r->is_auto ? __('Avtomatik') : __('Qo\'lda'))->color('gray'),
            TextColumn::make('hits')->label(__('O\'tishlar'))->sortable(),
            ToggleColumn::make('is_active')->label(__('Yoqilgan')),
        ])->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateDescription(PanelDefaults::emptyText(__('Nashrdagi sahifa slug\'i o\'zgarsa, avtomatik yaratiladi.')));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRedirects::route('/')];
    }
}
