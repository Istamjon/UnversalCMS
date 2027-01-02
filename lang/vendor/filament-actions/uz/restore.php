<?php

return [
    'single' => [
        'label' => 'Tiklash',
        'modal' => [
            'heading' => ':Label: tiklash',
            'actions' => [
                'restore' => [
                    'label' => 'Tiklash',
                ],
            ],
        ],
        'notifications' => [
            'restored' => [
                'title' => 'Tiklandi',
            ],
        ],
    ],
    'multiple' => [
        'label' => 'Tanlanganlarni tiklash',
        'modal' => [
            'heading' => 'Tanlanganlarni tiklash',
            'actions' => [
                'restore' => [
                    'label' => 'Tiklash',
                ],
            ],
        ],
        'notifications' => [
            'restored' => [
                'title' => 'Tiklandi',
            ],
            'restored_partial' => [
                'title' => ':total tadan :count tasi tiklandi',
                'missing_authorization_failure_message' => ':count tasiga ruxsat yo\'q.',
                'missing_processing_failure_message' => ':count tasida xato chiqdi.',
            ],
            'restored_none' => [
                'title' => 'Tiklanmadi',
                'missing_authorization_failure_message' => ':count tasiga ruxsat yo\'q.',
                'missing_processing_failure_message' => ':count tasida xato chiqdi.',
            ],
        ],
    ],
];
