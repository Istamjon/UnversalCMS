<?php

return [
    'column_manager' => [
        'position' => ':count tadan :position-o\'rin.',
        'reordered' => ':column :position-o\'ringa ko\'chdi.',
        'reordered_deferred' => ':column :position-o\'ringa ko\'chdi. Saqlash uchun "Qo\'llash"ni bosing.',
        'actions' => [
            'apply' => [
                'label' => 'Qo\'llash',
            ],
            'move_up' => [
                'label' => ':column: yuqoriga',
            ],
            'move_down' => [
                'label' => ':column: pastga',
            ],
            'reorder' => [
                'label' => 'Ustunni ko\'chirish',
            ],
            'reset' => [
                'label' => 'Tozalash',
            ],
        ],
    ],
    'columns' => [
        'actions' => [
            'label' => 'Amallar',
        ],
        'text' => [
            'actions' => [
                'collapse_list' => ':count tasini yashirish',
                'expand_list' => 'Yana :count ta',
            ],
            'more_list_items' => 'yana :count ta',
        ],
        'editable' => [
            'saving' => 'Saqlanmoqda...',
            'saved' => 'Saqlandi.',
            'failure' => 'Saqlangani aniq emas. Sahifani yangilang.',
            'unavailable' => 'Bu yozuvni tahrirlab bo\'lmaydi.',
        ],
        'icon' => [
            'boolean' => [
                'true' => 'Ha',
                'false' => 'Yo\'q',
            ],
        ],
        'select' => [
            'loading_message' => 'Yuklanmoqda...',
            'no_options_message' => 'Variant yo\'q.',
            'no_search_results_message' => 'Topilmadi.',
            'placeholder' => 'Tanlang',
            'searching_message' => 'Qidirilmoqda...',
            'search_prompt' => 'Qidirish uchun yozing',
        ],
    ],
    'fields' => [
        'bulk_select_page' => [
            'label' => 'Sahifadagi hammasini tanlash',
        ],
        'bulk_select_record' => [
            'label' => ':key-yozuvni tanlash',
        ],
        'bulk_select_group' => [
            'label' => ':title guruhini tanlash',
        ],
        'search' => [
            'indicator' => 'Qidiruv',
        ],
    ],
    'actions' => [
        'disable_reordering' => [
            'label' => 'Tartiblashni tugatish',
        ],
        'enable_reordering' => [
            'label' => 'Tartibni o\'zgartirish',
        ],
        'filter' => [
            'label' => 'Filtr',
        ],
        'open_bulk_actions' => [
            'label' => 'Tanlanganlar bilan amallar',
        ],
        'column_manager' => [
            'label' => 'Ustunlar',
        ],
        'reorder_record' => [
            'label' => ':key-yozuvni ko\'chirish',
        ],
        'move_record_up' => [
            'label' => ':label: yuqoriga',
        ],
        'move_record_down' => [
            'label' => ':label: pastga',
        ],
        'toggle_record_content' => [
            'label' => ':key-yozuvni yoyish yoki yig\'ish',
        ],
    ],
    'empty' => [
        'heading' => ':Model yo\'q',
        'description' => '',
    ],
    'filters' => [
        'actions' => [
            'apply' => [
                'label' => 'Qo\'llash',
            ],
            'remove' => [
                'label' => 'Filtrni olib tashlash',
            ],
            'remove_all' => [
                'label' => 'Filtrlarni tozalash',
                'tooltip' => 'Filtrlarni tozalash',
            ],
            'reset' => [
                'label' => 'Tozalash',
            ],
        ],
        'heading' => 'Filtr',
        'select' => [
            'relationship' => [
                'empty_option_label' => 'Yo\'q',
            ],
        ],
        'trashed' => [
            'label' => 'Savat',
            'only_trashed' => 'Faqat savatdagilar',
            'with_trashed' => 'Savatdagilar bilan',
            'without_trashed' => 'Savatdagilarsiz',
        ],
    ],
    'loading' => 'Yuklanmoqda...',
    'reordering' => [
        'position' => ':label, :count tadan :position-o\'rin',
        'moved' => ':label :position-o\'ringa ko\'chdi, jami :count ta',
    ],
    'reorder_indicator' => 'Qatorlarni sudrab tartiblang.',
    'result_count' => '{0} Topilmadi|[1,*] :count ta natija',
    'selection_indicator' => [
        'selected_count' => ':count ta tanlandi',
        'actions' => [
            'select_all' => [
                'label' => 'Hammasini tanlash (:count)',
            ],
            'deselect_all' => [
                'label' => 'Tanlovni bekor qilish',
            ],
        ],
    ],
    'default_model_label' => 'yozuv',
];
