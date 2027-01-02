<?php

namespace App\Filament\Resources\Submissions;

use App\Filament\Support\PanelDefaults;
use App\Filament\Support\TranslatedResource;
use App\Models\FormSubmission;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SubmissionResource extends Resource
{
    use TranslatedResource;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = FormSubmission::class;

    protected static ?string $slug = 'submissions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Boshqaruv';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'ariza';

    protected static ?string $pluralModelLabel = 'Arizalar';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return ($n = FormSubmission::where('status', 'new')->count()) ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        $states = ['new' => __('Yangi'), 'in_progress' => __('Ishlanmoqda'), 'done' => __('Yopilgan'), 'spam' => __('Spam')];

        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('created_at')->label(__('Vaqti'))->dateTime('d.m.Y H:i')->sortable(),
            TextColumn::make('name')->label(__('Ism'))->searchable()->weight('medium'),
            TextColumn::make('contact')->label(__('Aloqa'))->state(fn (FormSubmission $r) => array_values(array_filter([$r->phone, $r->email])))->listWithLineBreaks()->copyable()->searchable(['phone', 'email']),
            TextColumn::make('message')->label(__('Xabar'))->limit(80)->wrap()->searchable(),
            SelectColumn::make('status')->label(__('Holat'))->options($states)->selectablePlaceholder(false),
        ])->filters([SelectFilter::make('status')->label(__('Holat'))->options($states)])
            ->recordActions([
                Action::make('read')->label(__('O\'qish'))->icon(Heroicon::OutlinedEye)->modalHeading(fn (FormSubmission $r) => $r->name)->modalSubmitAction(false)->modalCancelActionLabel(__('Yopish'))
                    ->modalContent(fn (FormSubmission $r) => view('filament.submission', ['s' => $r])),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkAction::make('export')->label(__('CSV eksport'))->icon(Heroicon::OutlinedArrowDownTray)->action(fn ($records) => response()->streamDownload(function () use ($records) {
                $out = fopen('php://output', 'wb');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, [__('Vaqti'), __('Ism'), __('Email'), __('Telefon'), __('Xabar'), __('Sahifa')], escape: '');
                foreach ($records as $r) {
                    // =, +, -, @ bilan boshlangan katakni Excel formula deb bajarmasin
                    fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v, [$r->created_at->inSiteTime()->format('Y-m-d H:i'), $r->name, $r->email, $r->phone, $r->message, $r->page_url]), escape: '');
                }
                fclose($out);
            }, 'arizalar-'.date('Y-m-d').'.csv')), DeleteBulkAction::make()->modalDescription(__('Tiklab bo\'lmaydi.'))])
            ->emptyStateDescription(PanelDefaults::emptyText(__('Aloqa formasidan kelgan xabarlar shu yerga tushadi.')));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSubmissions::route('/')];
    }
}
