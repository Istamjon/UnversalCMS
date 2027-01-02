<?php

return [
    'title' => 'Kirish',
    'heading' => 'Panelga kirish',
    'actions' => [
        'request_password_reset' => [
            'label' => 'Parol esdan chiqdimi?',
        ],
    ],
    'form' => [
        'email' => [
            'label' => 'Email',
        ],
        'actions' => [
            'authenticate' => [
                'label' => 'Kirish',
            ],
        ],
    ],
    'messages' => [
        'failed' => 'Email yoki parol noto\'g\'ri.',
    ],
    'notifications' => [
        'throttled' => [
            'title' => 'Urinishlar juda ko\'p',
            'body' => ':seconds soniyadan keyin qayta urining.',
        ],
    ],
];
