<?php

namespace App\Filament\Resources\ApiKeys\Pages;

use App\Filament\Resources\ApiKeys\ApiKeyResource;
use App\Models\ApiKey;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageApiKeys extends ManageRecords
{
    protected static string $resource = ApiKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')->label('Kalit yaratish')->schema([
                TextInput::make('name')->label('Nomi')->required()->maxLength(120)->placeholder('Next.js sayt'),
                TextInput::make('rate_limit')->label('Daqiqasiga so\'rov')->numeric()->default(120)->minValue(10)->maxValue(6000)->required(),
            ])->action(function (array $data) {
                [, $plain] = ApiKey::issue($data['name'], (int) $data['rate_limit']);
                Notification::make()->success()->persistent()->title('Kalit yaratildi, hozir nusxalab oling')->body('Keyin qayta ko\'rsatilmaydi: '.$plain)->send();
            }),
        ];
    }
}
