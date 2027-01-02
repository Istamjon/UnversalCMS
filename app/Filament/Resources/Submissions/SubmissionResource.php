<?php

namespace App\Filament\Resources\Submissions;

use App\Cms\Forms\TelegramDelivery;
use App\Cms\Settings;
use App\Filament\Support\PanelDefaults;
use App\Filament\Support\TranslatedResource;
use App\Models\Form;
use App\Models\FormSubmission;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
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

        return $table->modifyQueryUsing(fn ($query) => $query->with('form'))->defaultSort('id', 'desc')->columns([
            TextColumn::make('created_at')->label(__('Vaqti'))->dateTime('d.m.Y H:i')->sortable(),
            TextColumn::make('name')->label(__('Ism'))->searchable()->weight('medium'),
            TextColumn::make('contact')->label(__('Aloqa'))->state(fn (FormSubmission $r) => array_values(array_filter([$r->phone, $r->email])))->listWithLineBreaks()->copyable()->searchable(['phone', 'email']),
            TextColumn::make('form.name')->label(__('Forma'))->placeholder('-')->toggleable()->visible(fn () => Form::count() > 1),
            TextColumn::make('message')->label(__('Xabar'))->limit(80)->wrap()->searchable(),
            TextColumn::make('telegram')->label(__('Telegram'))->badge()->state(fn (FormSubmission $r) => TelegramDelivery::status($r)['text'] ?? null)->color(fn (FormSubmission $r) => TelegramDelivery::status($r)['color'] ?? 'gray')
                ->tooltip(fn (FormSubmission $r) => TelegramDelivery::status($r)['error'] ?? null)->placeholder('-')->toggleable()->visible(fn () => Settings::get('telegram.token') || FormSubmission::whereNotNull('telegram')->exists()),
            SelectColumn::make('status')->label(__('Holat'))->options($states)->selectablePlaceholder(false),
        ])->filters([
            SelectFilter::make('status')->label(__('Holat'))->options($states),
            SelectFilter::make('form_id')->label(__('Forma'))->options(fn () => Form::orderBy('id')->pluck('name', 'id')),
        ])
            ->recordActions([
                Action::make('read')->label(__('O\'qish'))->icon(Heroicon::OutlinedEye)->modalHeading(fn (FormSubmission $r) => $r->name)->modalSubmitAction(false)->modalCancelActionLabel(__('Yopish'))
                    ->modalContent(fn (FormSubmission $r) => view('filament.submission', ['s' => $r])),
                Action::make('telegram')->label(__('Telegramga yuborish'))->icon(Heroicon::OutlinedPaperAirplane)->color('gray')->iconButton()->tooltip(__('Telegramga yuborish'))
                    ->visible(fn (FormSubmission $r) => in_array($r->telegram['state'] ?? '', ['wait', 'failed'], true) && TelegramDelivery::config($r->form))
                    ->action(function (FormSubmission $record) {
                        $sent = TelegramDelivery::resend($record);
                        $note = Notification::make()->title($sent ? __('Yuborildi') : __('Yuborilmadi'))->body($sent ? null : e(TelegramDelivery::status($record)['error'] ?? ''));
                        ($sent ? $note->success() : $note->danger()->persistent())->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkAction::make('export')->label(__('CSV eksport'))->icon(Heroicon::OutlinedArrowDownTray)->action(fn ($records) => response()->streamDownload(function () use ($records) {
                $out = fopen('php://output', 'wb');
                fwrite($out, "\xEF\xBB\xBF");
                // Har formaning o'z maydonlari bor: bir xil nomlilari bitta ustunga tushadi
                $extra = $records->flatMap(fn (FormSubmission $r) => array_column($r->extra(), 'label'))->unique()->values()->all();
                $safe = fn (array $row) => array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v, $row);
                fputcsv($out, $safe([__('Vaqti'), __('Ism'), __('Email'), __('Telefon'), __('Xabar'), __('Sahifa'), __('Forma'), ...$extra]), escape: '');
                foreach ($records as $r) {
                    // =, +, -, @ bilan boshlangan katakni Excel formula deb bajarmasin
                    $answers = array_column($r->extra(), 'value', 'label');
                    fputcsv($out, $safe([$r->created_at->inSiteTime()->format('Y-m-d H:i'), $r->name, $r->email, $r->phone, $r->message, $r->page_url, $r->form?->name, ...array_map(fn ($label) => $answers[$label] ?? '', $extra)]), escape: '');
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
