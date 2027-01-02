<?php

namespace App\Filament\Support;

use App\Enums\Status;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

/** Yozuvlar ro'yxati: tepada holat bo'limlari, har birida nechta yozuv borligi. */
abstract class ListEntries extends ListRecords
{
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Yangi '.mb_strtolower(static::$resource::getModelLabel()))->icon(Heroicon::Plus)];
    }

    /** Holat har til uchun alohida, shuning uchun yozuv kamida bitta tilda shu holatda bo'lsa bo'limga tushadi. */
    public function getTabs(): array
    {
        $filter = fn (Builder $query, ?\Closure $match) => $match ? $query->whereHas('translations', $match) : $query;
        $tab = fn (string $label, ?\Closure $match = null) => Tab::make($label)
            ->badge($filter(static::$resource::getEloquentQuery()->whereNull('deleted_at'), $match)->count())
            ->badgeColor('gray')
            ->modifyQueryUsing(fn (Builder $query) => $filter($query, $match));

        return [
            'all' => $tab('Hammasi'),
            'published' => $tab('Nashrda', fn ($q) => $q->where('status', Status::Published->value)->where('published_at', '<=', now())),
            'draft' => $tab('Qoralama', fn ($q) => $q->where('status', Status::Draft->value)),
            'review' => $tab('Tekshiruvda', fn ($q) => $q->where('status', Status::Review->value)),
            'scheduled' => $tab('Rejada', fn ($q) => $q->where('status', Status::Published->value)->where('published_at', '>', now())),
        ];
    }
}
