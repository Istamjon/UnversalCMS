<?php

return [
    'label' => 'Yoqish',
    'modal' => [
        'heading' => 'Ikki bosqichli kirishni yoqish',
        'description' => <<<'BLADE'
            Telefoningizda Google Authenticator (<x-filament::link href="https://itunes.apple.com/us/app/google-authenticator/id388497605" target="_blank">iOS</x-filament::link>, <x-filament::link href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" target="_blank">Android</x-filament::link>) yoki shunga o'xshash ilova bo'lsin.
            BLADE,
        'content' => [
            'qr_code' => ['instruction' => 'Ilova bilan QR kodni skanerlang:', 'alt' => 'Ilova bilan skanerlanadigan QR kod'],
            'text_code' => ['instruction' => 'Yoki kodni qo\'lda kiriting:', 'messages' => ['copied' => 'Nusxalandi']],
            'recovery_codes' => ['instruction' => 'Zaxira kodlarni ishonchli joyga saqlang. Ular faqat hozir ko\'rinadi, telefon yo\'qolsa shular bilan kirasiz:'],
        ],
        'form' => [
            'password' => ['label' => 'Joriy parol', 'validation_attribute' => 'joriy parol'],
            'code' => [
                'label' => 'Ilovadagi 6 xonali kod',
                'validation_attribute' => 'kod',
                'below_content' => 'Shu kod har kirishda so\'raladi.',
                'messages' => ['invalid' => 'Kod noto\'g\'ri.', 'rate_limited' => 'Urinishlar juda ko\'p. Keyinroq qayta urining.'],
            ],
        ],
        'actions' => ['submit' => ['label' => 'Yoqish']],
    ],
    'notifications' => ['enabled' => ['title' => 'Ikki bosqichli kirish yoqildi']],
];
