<?php

namespace App\Filament\Pages;

use App\Cms\Access\Roles;
use App\Cms\Languages;
use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Password;
use SensitiveParameter;

/** Foydalanuvchining o'z profili. Rol va tillarni faqat administrator o'zgartiradi. */
class MyProfile extends EditProfile
{
    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->inlineLabel(false);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Shaxsiy ma\'lumot'))->columns(2)->schema([
                $this->getNameFormComponent()->maxLength(120),
                $this->getEmailFormComponent()->maxLength(190)->live(onBlur: true),
                TextEntry::make('role')->label(__('Rol'))->state(fn () => $this->getUser()->roleLabel()),
                TextEntry::make('languages')->label(__('Ruxsat etilgan tillar'))->html()
                    ->state(fn () => count($open = Roles::localesOf($this->getUser()->role, $this->getUser()->locales ?? [])) < Languages::all()->count() ? new HtmlString(Languages::marks($open)) : __('Hammasi')),
            ]),
            Section::make(__('Parol'))->description(__('O\'zgartirmasangiz, bo\'sh qoldiring.'))->columns(2)->schema([
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]),
            $this->getCurrentPasswordFormComponent(),
        ]);
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')->label(__('Yangi parol'))->password()->revealable()->autocomplete('new-password')
            ->rule(Password::default())->maxLength(190)->helperText(__('Kamida 10 ta belgi'))->live(onBlur: true)
            ->dehydrated(fn (#[SensitiveParameter] $state): bool => filled($state))
            ->dehydrateStateUsing(fn (#[SensitiveParameter] $state): string => Hash::make($state));
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        // Moslik xatosi shu maydonda chiqadi. Maydon doim ko'rinadi, forma yozish paytida sakramaydi.
        return TextInput::make('passwordConfirmation')->label(__('Yangi parolni takrorlang'))->password()->revealable()->autocomplete('new-password')
            ->required(fn (Get $get): bool => filled($get('password')))->same('password')->validationMessages(['same' => __('Parollar mos kelmadi.')])->dehydrated(false);
    }
}
