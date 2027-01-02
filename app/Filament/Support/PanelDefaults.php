<?php

namespace App\Filament\Support;

use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Table;

/** Panelning hamma ekranida bir xil bo'lishi kerak bo'lgan odatlar. */
class PanelDefaults
{
    public static function apply(): void
    {
        Table::configureUsing(fn (Table $table) => $table
            ->stackedOnMobile()
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering) => $action->button()->color('gray')->label($isReordering ? __('Tayyor') : __('Tartiblash')))
            ->filtersTriggerAction(fn (Action $action) => $action->extraAttributes(fn (Table $table) => $table->getActiveFiltersCount() ? [] : ['class' => 'cms-no-filter']))
            ->emptyStateHeading(fn (Table $table) => static::isNarrowed($table) ? __('Hech narsa topilmadi') : __(':value hali yo\'q', ['value' => $table->getPluralModelLabel()]))
            ->emptyStateDescription(static::emptyText(null)));

        CreateAction::configureUsing(fn (CreateAction $action) => $action->icon(Heroicon::Plus)->createAnother(false)->modalHeading(fn () => __('Yangi :value', ['value' => $action->getModelLabel()])));
        DeleteAction::configureUsing(fn (DeleteAction $action) => $action->modalDescription(__('Tiklab bo\'lmaydi.')));
        ForceDeleteAction::configureUsing(fn (ForceDeleteAction $action) => $action->modalDescription(__('Tiklab bo\'lmaydi.')));
        FileUpload::configureUsing(fn (FileUpload $field) => $field->placeholder(__('Faylni shu yerga tashlang yoki :choose', ['choose' => '<span class="filepond--label-action">'.__('tanlang').'</span>'])));
        // Brauzer saqlangan login yoki manzilni begona maydonga yozib qo'ymasin. Kirish va parol maydonlari o'zinikini belgilaydi.
        TextInput::configureUsing(fn (TextInput $input) => $input->autocomplete(false));
        // "Yo'q" xato emas: qizil belgi o'rniga kulrang chiziqcha.
        IconColumn::configureUsing(fn (IconColumn $column) => $column->falseIcon(Heroicon::Minus)->falseColor('gray'));
    }

    /** public/cms/admin.js ichidagi yozuvlar. @return array<string, string> */
    public static function scriptTexts(): array
    {
        $texts = ['Ko\'rib chiqish ochilmadi', 'Qayta urinib ko\'ring.', 'HTML kodi', 'Zaxira nusxa olinmadi', 'Zaxira nusxa: :value', 'Zaxira nusxa olindi, :value', 'Zaxira nusxa yoqilgan', 'Havola noto\'g\'ri. Masalan: /aloqa yoki https://sayt.uz', 'Havola matnini yozing.',
            'Yuqoriga', 'Pastga', 'Nusxa olish', 'Matn rangi', 'Matn foni', 'Sariq', 'Yashil', 'Ko\'k', 'Qizil', 'Binafsha', 'To\'q sariq', 'Kulrang', 'Rang kodi noto\'g\'ri. Masalan: #1f5fbf', 'Bu matn va fon rangi birga yomon o\'qiladi.', 'Bu rang yomon o\'qiladi.', 'Oq fonda yomon o\'qiladi.', 'Qorong\'i mavzuda yomon o\'qiladi.'];

        return array_combine($texts, array_map(fn (string $text) => __($text), $texts));
    }

    /** Qidiruv yoki filtr sababli bo'sh qolgan jadvalda boshqa maslahat chiqadi. */
    public static function emptyText(?string $text): Closure
    {
        return fn (Table $table) => static::isNarrowed($table) ? __('Qidiruv yoki filtrni o\'zgartiring.') : $text;
    }

    private static function isNarrowed(Table $table): bool
    {
        return $table->hasSearch() || $table->getActiveFiltersCount() > 0;
    }
}
