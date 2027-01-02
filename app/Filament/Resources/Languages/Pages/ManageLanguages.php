<?php

namespace App\Filament\Resources\Languages\Pages;

use App\Cms\LocaleFile;
use App\Filament\Resources\Languages\LanguageResource;
use App\Models\AuditLog;
use App\Models\Language;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use RuntimeException;

class ManageLanguages extends ManageRecords
{
    protected static string $resource = LanguageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')->label(__('Fayldan yuklash'))->color('gray')->icon(Heroicon::OutlinedArrowUpTray)->visible(fn () => auth()->user()->can('create', Language::class))
                ->modalDescription(__('Yuklab olingan til fayli (JSON). Til bor bo\'lsa, matnlari yangilanadi. Bo\'lmasa, yangi til nofaol holda qo\'shiladi.'))->modalSubmitActionLabel(__('Yuklash'))->modalWidth('md')
                ->schema([FileUpload::make('file')->label(__('Til fayli'))->required()->storeFiles(false)->acceptedFileTypes(['application/json', 'text/plain'])->maxSize(1024)])
                ->action(function (array $data, Action $action) {
                    try {
                        $result = LocaleFile::import((string) file_get_contents($data['file']->getRealPath()), auth()->user());
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title(__('Yuklanmadi'))->body($e->getMessage())->persistent()->send();
                        $action->halt();

                        return;
                    }
                    AuditLog::record('language.imported', $result['language']->name);
                    Notification::make()->success()->persistent()->title($result['created'] ? __('Til qo\'shildi: :value', ['value' => $result['language']->name]) : __('Til yangilandi: :value', ['value' => $result['language']->name]))
                        ->body(__(':count ta matn olindi.', ['count' => $result['texts']]).($result['skipped'] ? ' '.__(':count tasi mos kelmadi va o\'tkazib yuborildi.', ['count' => $result['skipped']]) : '')
                            .($result['created'] ? ' '.__('Sahifalar tarjimasi tayyor bo\'lgach, uni faol qiling.') : ''))->send();
                }),
            CreateAction::make(),
        ];
    }
}
