<?php

namespace App\Filament\Resources\Forms;

use App\Cms\Forms\FormSchema;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Filament\Support\TranslatedResource;
use App\Models\AuditLog;
use App\Models\Form;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class FormResource extends Resource
{
    use TranslatedResource;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = Form::class;

    protected static ?string $slug = 'forms';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Kontent';

    protected static ?int $navigationSort = 7;

    protected static ?string $modelLabel = 'forma';

    protected static ?string $pluralModelLabel = 'Formalar';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            static::nameField(),
            Select::make('template')->label(__('Nimadan boshlaymiz'))->options(FormSchema::templates())->default('contact')->required()->selectablePlaceholder(false)->dehydrated(),
        ]);
    }

    public static function nameField(): TextInput
    {
        return TextInput::make('name')->label(__('Nomi'))->required()->maxLength(120)->helperText(__('Faqat panelda ko\'rinadi'));
    }

    /** @param array{name: string, template?: string} $data */
    public static function build(array $data): Form
    {
        $form = Form::create(['key' => static::key($data['name']), 'name' => $data['name'], 'style' => [], ...FormSchema::template((string) ($data['template'] ?? 'blank'))]);
        AuditLog::record('form.created', $form->name);

        return $form;
    }

    /** API manzilidagi kod, keyin o'zgarmaydi. */
    private static function key(string $name): string
    {
        $base = rtrim(substr(Str::slug($name), 0, 50), '-') ?: 'forma';
        for ($key = $base, $n = 2; Form::where('key', $key)->exists(); $n++) {
            $key = $base.'-'.$n;
        }

        return $key;
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->withCount('submissions'))->defaultSort('id')->columns([
            TextColumn::make('name')->label(__('Nomi'))->weight('medium')->searchable(),
            TextColumn::make('fields')->label(__('Maydonlar'))->state(fn (Form $r) => count($r->fields())),
            TextColumn::make('steps')->label(__('Bosqichlar'))->state(fn (Form $r) => count($r->steps ?? [])),
            TextColumn::make('submissions_count')->label(__('Arizalar'))->color('primary')
                ->url(fn (Form $r) => SubmissionResource::canViewAny() ? SubmissionResource::getUrl('index', ['filters' => ['form_id' => ['value' => $r->id]]]) : null),
        ])->recordUrl(fn (Form $record) => static::getUrl('edit', ['record' => $record]))->recordActions([
            EditAction::make()->url(fn (Form $record) => static::getUrl('edit', ['record' => $record])),
            Action::make('copy')->label(__('Nusxa olish'))->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')->visible(fn () => static::canCreate())
                ->action(function (Form $record) {
                    $name = mb_substr($record->name, 0, 110).' 2';
                    $copy = Form::create([...$record->only(['steps', 'settings', 'style']), 'name' => $name, 'key' => static::key($name)]);
                    AuditLog::record('form.created', $copy->name);
                }),
            DeleteAction::make()->modalDescription(__('Bu forma turgan sahifalarda asosiy aloqa formasi chiqadi. Kelgan arizalar qoladi.'))->after(fn (Form $record) => AuditLog::record('form.deleted', $record->name)),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageForms::route('/'), 'edit' => Pages\EditForm::route('/{record}/edit')];
    }
}
