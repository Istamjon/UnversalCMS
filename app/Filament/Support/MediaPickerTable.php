<?php

namespace App\Filament\Support;

use App\Filament\Resources\Media\MediaResource;
use App\Models\Media;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Rasm tanlash oynasidagi jadval. */
class MediaPickerTable
{
    public static function configure(Table $table): Table
    {
        return $table->query(fn () => Media::query()->where('mime', 'like', 'image/%'))
            ->modelLabel(__('rasm'))->pluralModelLabel(__('Rasmlar'))
            ->defaultSort('id', 'desc')->contentGrid(['default' => 2, 'md' => 4, 'xl' => 6])->paginated([24, 48])->defaultPaginationPageOption(24)
            ->searchPlaceholder(__('Nomi bo\'yicha qidirish'))
            ->columns([
                Stack::make([
                    ImageColumn::make('preview')->state(fn (Media $r) => url($r->thumb()))->height(120)->width('100%')->checkFileExistence(false)
                        ->extraImgAttributes(['class' => 'cms-thumb', 'loading' => 'lazy']),
                    TextColumn::make('name')->searchable()->limit(28)->size('sm'),
                    TextColumn::make('info')->color('gray')->size('xs')->state(fn (Media $r) => MediaResource::info($r)),
                ])->space(1),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)->deferFilters(false)->filtersFormColumns(2)
            ->filters([
                SelectFilter::make('folder_id')->label(__('Papka'))->options(fn () => MediaResource::folders())->visible(fn () => MediaResource::folders() !== []),
                SelectFilter::make('mime')->label(__('Turi'))->options(['image/jpeg' => __('JPG'), 'image/png' => __('PNG'), 'image/webp' => __('WebP'), 'image/svg+xml' => __('SVG'), 'image/gif' => __('GIF')]),
            ])
            ->emptyStateDescription(PanelDefaults::emptyText(__('Birinchi rasmni yuqoridagi tugma bilan yuklang.')));
    }
}
