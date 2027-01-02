<?php

return [
    'columns' => [
        'editable' => [
            'saving' => 'Сохранение...',
            'saved' => 'Сохранено.',
            'failure' => 'Не удалось подтвердить сохранение. Обновите страницу.',
            'unavailable' => 'Эту запись уже нельзя изменить.',
        ],
        'icon' => [
            'boolean' => [
                'true' => 'Да',
                'false' => 'Нет',
            ],
        ],
    ],
    'actions' => [
        'reorder_record' => [
            'label' => 'Переместить: :key',
        ],
        'move_record_up' => [
            'label' => 'Выше: :label',
        ],
        'move_record_down' => [
            'label' => 'Ниже: :label',
        ],
        'toggle_record_content' => [
            'label' => 'Развернуть или свернуть: :key',
        ],
    ],
    'loading' => 'Загрузка...',
    'reordering' => [
        'position' => ':label, :position из :count.',
        'moved' => ':label: теперь :position из :count.',
    ],
    'result_count' => 'Результатов: :count',
];
