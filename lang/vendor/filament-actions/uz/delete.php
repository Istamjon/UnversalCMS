<?php

return [
    'single' => [
        'modal' => [
            'heading' => ':Label: o\'chirish',
        ],
    ],
    'multiple' => [
        'modal' => [
            'heading' => 'Tanlanganlarni o\'chirish',
        ],
        'notifications' => [
            'deleted' => [
                'title' => 'O\'chirildi',
            ],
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
