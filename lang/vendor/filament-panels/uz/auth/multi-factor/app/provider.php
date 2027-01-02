<?php

return [
    'management_schema' => [
        'actions' => [
            'label' => 'Kod beradigan ilova',
            'below_content' => 'Kirishda paroldan keyin telefondagi ilova bergan 6 xonali kod so\'raladi.',
            'messages' => ['enabled' => 'Yoqilgan', 'disabled' => 'O\'chiq'],
        ],
    ],
    'login_form' => [
        'label' => 'Ilovadagi kod bilan',
        'code' => [
            'label' => 'Ilovadagi 6 xonali kod',
            'validation_attribute' => 'kod',
            'actions' => ['use_recovery_code' => ['label' => 'Zaxira kod bilan kirish']],
            'messages' => ['invalid' => 'Kod noto\'g\'ri.'],
        ],
        'recovery_code' => [
            'label' => 'Zaxira kod',
            'validation_attribute' => 'zaxira kod',
            'messages' => ['invalid' => 'Zaxira kod noto\'g\'ri.'],
        ],
    ],
];
