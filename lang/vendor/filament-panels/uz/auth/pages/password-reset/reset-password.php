<?php

return [
    'title' => 'Yangi parol',
    'heading' => 'Yangi parol',
    'form' => [
        'email' => [
            'label' => 'Email',
        ],
        'password' => [
            'label' => 'Yangi parol',
            'validation_attribute' => 'parol',
        ],
        'password_confirmation' => [
            'label' => 'Parolni takrorlang',
        ],
        'actions' => [
            'reset' => [
                'label' => 'Parolni saqlash',
            ],
        ],
    ],
    'notifications' => [
        'throttled' => [
            'title' => 'Urinishlar juda ko\'p',
            'body' => ':seconds soniyadan keyin qayta urining.',
        ],
    ],
];
