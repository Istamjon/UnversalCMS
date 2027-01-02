<?php

return [
    'label' => 'Yangi zaxira kodlar',
    'modal' => [
        'heading' => 'Yangi zaxira kodlar olish',
        'description' => 'Zaxira kodlar yo\'qolgan bo\'lsa, yangisini oling. Eskilari darhol ishlamay qoladi.',
        'form' => [
            'code' => [
                'label' => 'Ilovadagi 6 xonali kod',
                'validation_attribute' => 'kod',
                'messages' => ['invalid' => 'Kod noto\'g\'ri.', 'rate_limited' => 'Urinishlar juda ko\'p. Keyinroq qayta urining.'],
            ],
            'password' => ['label' => 'Joriy parol', 'validation_attribute' => 'joriy parol'],
        ],
        'actions' => ['submit' => ['label' => 'Yangi kodlar olish']],
    ],
    'notifications' => ['regenerated' => ['title' => 'Yangi zaxira kodlar tayyor']],
    'show_new_recovery_codes' => [
        'modal' => [
            'heading' => 'Yangi zaxira kodlar',
            'description' => 'Ularni ishonchli joyga saqlang. Kodlar faqat hozir ko\'rinadi, telefon yo\'qolsa shular bilan kirasiz:',
            'actions' => ['submit' => ['label' => 'Yopish']],
        ],
    ],
];
