<?php

namespace App\Filament\Widgets;

use App\Cms\Languages;
use App\Enums\EntryType;
use App\Enums\Status;
use App\Filament\Resources\CaseStudies\CaseStudyResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Vacancies\VacancyResource;
use App\Filament\Support\EntryResource;
use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\FormSubmission;
use Filament\Widgets\Widget;

class Overview extends Widget
{
    protected string $view = 'filament.overview';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    protected function getViewData(): array
    {
        $counts = EntryTranslation::whereHas('entry', fn ($q) => $q->whereNull('deleted_at'))
            ->selectRaw('type, locale, status, count(*) as total')->groupBy('type', 'locale', 'status')->toBase()->get();
        $totals = Entry::selectRaw('type, count(*) as total')->groupBy('type')->toBase()->pluck('total', 'type');
        $matrix = [];
        foreach (EntryType::cases() as $type) {
            foreach (Languages::options() as $code => $name) {
                $matrix[$type->value][$code] = (int) $counts->where('type', $type->value)->where('locale', $code)->where('status', 'published')->sum('total');
            }
        }

        return [
            'types' => EntryType::cases(), 'totals' => $totals, 'matrix' => $matrix, 'languages' => Languages::options(),
            'review' => EntryTranslation::with('entry')->whereHas('entry', fn ($q) => $q->whereNull('deleted_at'))->where('status', Status::Review->value)->latest('updated_at')->limit(5)->get(),
            'missing' => Entry::with('translations')->has('translations', '<', count(Languages::codes()))->latest('updated_at')->limit(5)->get(),
            'recent' => EntryTranslation::with('entry')->whereHas('entry', fn ($q) => $q->whereNull('deleted_at'))->latest('updated_at')->limit(8)->get(),
            'submissions' => auth()->user()->allows('submissions.manage') ? FormSubmission::where('status', 'new')->latest('id')->limit(5)->get() : collect(),
        ];
    }

    /** @return class-string<EntryResource> */
    public static function resource(EntryType $type): string
    {
        return match ($type) {
            EntryType::Page => PageResource::class,
            EntryType::Post => PostResource::class,
            EntryType::CaseStudy => CaseStudyResource::class,
            EntryType::Vacancy => VacancyResource::class,
        };
    }

    public static function editUrl(EntryTranslation $t): string
    {
        return static::resource($t->type)::getUrl('edit', ['record' => $t->entry_id, 'lang' => $t->locale]);
    }
}
