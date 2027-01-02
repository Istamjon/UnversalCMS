<?php

$late = 'Urinishlar juda ko\'p. Keyinroq qayta urining.';

return [
    'label' => 'O\'chirish',
    'modal' => [
        'heading' => 'Ikki bosqichli kirishni o\'chirish',
        'description' => 'O\'chirilsa, panelga parolning o\'zi bilan kiriladi.',
        'form' => [
            'password' => ['label' => 'Joriy parol', 'validation_attribute' => 'joriy parol'],
            'code' => [
                'label' => 'Ilovadagi 6 xonali kod',
                'validation_attribute' => 'kod',
                'actions' => ['use_recovery_code' => ['label' => 'Zaxira kod kiritish']],
                'messages' => ['invalid' => 'Kod noto\'g\'ri.', 'rate_limited' => $late],
            ],
            'recovery_code' => [
                'label' => 'Zaxira kod',
                'validation_attribute' => 'zaxira kod',
                'messages' => ['invalid' => 'Zaxira kod noto\'g\'ri.', 'rate_limited' => $late],
            ],
        ],
        'actions' => ['submit' => ['label' => 'O\'chirish']],
    ],
    'notifications' => ['disabled' => ['title' => 'Ikki bosqichli kirish o\'chirildi']],
];
