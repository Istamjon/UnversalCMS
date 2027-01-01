<?php

namespace App\Filament\Resources\Vacancies;

use App\Enums\EntryType;
use App\Filament\Support\EntryResource;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;

class VacancyResource extends EntryResource
{
    protected static ?string $slug = 'vacancies';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    public static function type(): EntryType
    {
        return EntryType::Vacancy;
    }

    protected static function metaFields(\Closure $locked): array
    {
        return [
            TextInput::make('meta.city')->label('Shahar')->maxLength(120)->disabled($locked)
                ->requiredUnless('meta.remote', true)->validationMessages(['required_unless' => 'Shaharni yozing yoki masofaviy ishni belgilang.']),
            Toggle::make('meta.remote')->label('Masofaviy ish')->disabled($locked),
            Select::make('meta.employment_type')->label('Bandlik turi')->required()->default('FULL_TIME')->disabled($locked)->options([
                'FULL_TIME' => 'To\'liq bandlik', 'PART_TIME' => 'Yarim bandlik', 'CONTRACTOR' => 'Shartnoma asosida', 'INTERN' => 'Amaliyot',
            ]),
            TextInput::make('meta.salary_from')->label('Maosh, dan')->numeric()->minValue(0)->disabled($locked),
            TextInput::make('meta.salary_to')->label('Maosh, gacha')->numeric()->minValue(0)->disabled($locked),
            Select::make('meta.salary_currency')->label('Valyuta')->default('UZS')->options(['UZS' => 'UZS', 'USD' => 'USD', 'EUR' => 'EUR', 'RUB' => 'RUB'])->disabled($locked),
            DatePicker::make('meta.valid_through')->label('Ariza muddati')->disabled($locked),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVacancies::route('/'),
            'create' => Pages\CreateVacancy::route('/create'),
            'edit' => Pages\EditVacancy::route('/{record}/edit'),
        ];
    }
}
