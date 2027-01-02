<?php

return [
    'single' => [
        'label' => 'Butunlay o\'chirish',
        'modal' => [
            'heading' => ':Label: butunlay o\'chirish',
        ],
    ],
    'multiple' => [
        'label' => 'Tanlanganlarni butunlay o\'chirish',
        'modal' => [
            'heading' => 'Tanlanganlarni butunlay o\'chirish',
        ],
        'notifications' => [
            'deleted_partial' => [
                'title' => ':total tadan :count tasi o\'chirildi',
                'missing_authorization_failure_message' => ':count tasiga ruxsat yo\'q.',
                'missing_processing_failure_message' => ':count tasida xato chiqdi.',
            ],
            'deleted_none' => [
                'title' => 'O\'chirilmadi',
                'missing_authorization_failure_message' => ':count tasiga ruxsat yo\'q.',
                'missing_processing_failure_message' => ':count tasida xato chiqdi.',
            ],
        ],
    ],
];
