<?php

return [
    'label' => 'Profil',
    'form' => [
        'email' => [
            'label' => 'Email',
        ],
        'actions' => [
            'save' => [
                'label' => 'Saqlash',
            ],
        ],
        'password' => [
            'label' => 'Yangi parol',
        ],
        'password_confirmation' => [
            'label' => 'Yangi parolni takrorlang',
        ],
        'current_password' => [
            'label' => 'Joriy parol',
            'below_content' => 'Email yoki parolni o\'zgartirish uchun kerak.',
            'validation_attribute' => 'joriy parol',
        ],
    ],
    'multi_factor_authentication' => [
        'label' => 'Ikki bosqichli kirish',
    ],
    'actions' => [
        'cancel' => [
            'label' => 'Bekor qilish',
        ],
    ],
];
