<?php

return [
    // Haqiqiy limitni hosting va har bir forma belgilaydi. Standart 12 MB media va yangilash fayllari uchun kam.
    'temporary_file_upload' => [
        'disk' => 'local',
        'rules' => ['required', 'file', 'max:524288'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => ['png', 'gif', 'jpg', 'jpeg', 'webp'],
        'max_upload_time' => 30,
        'cleanup' => true,
    ],
];
