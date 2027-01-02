<?php

return [
    'builder' => [
        'reordering' => [
            'item' => 'Blok',
            'position' => ':label, :count tadan :position-o\'rin',
            'moved' => ':label :position-o\'ringa ko\'chdi, jami :count ta',
        ],
        'block_picker' => [
            'no_search_results_message' => 'Blok topilmadi.',
            'search_prompt' => 'Blok qidirish',
        ],
        'actions' => [
            'edit' => [
                'label' => 'Tahrirlash',
                'modal' => [
                    'heading' => 'Tahrirlash',
                    'actions' => [
                        'save' => [
                            'label' => 'Saqlash',
                        ],
                    ],
                ],
            ],
            'move_down' => [
                'label' => 'Pastga',
            ],
            'move_up' => [
                'label' => 'Yuqoriga',
            ],
            'collapse_all' => [
                'label' => 'Hammasini yig\'ish',
            ],
            'expand_all' => [
                'label' => 'Hammasini yoyish',
            ],
        ],
    ],
    'checkbox_list' => [
        'required_description' => 'Kamida bittasini tanlang.',
    ],
    'color_picker' => [
        'panel_label' => 'Rang tanlash',
    ],
    'date_time_picker' => [
        'month_select' => [
            'label' => 'Oy',
        ],
        'year_input' => [
            'label' => 'Yil',
        ],
        'hour_input' => [
            'label' => 'Soat',
        ],
        'minute_input' => [
            'label' => 'Daqiqa',
        ],
        'second_input' => [
            'label' => 'Soniya',
        ],
    ],
    'file_upload' => [
        'placeholder' => 'Fayl yo\'q',
        'actions' => [
            'download' => [
                'label' => 'Yuklab olish',
            ],
            'open' => [
                'label' => 'Yangi oynada ochish',
            ],
        ],
        'editor' => [
            'label' => 'Rasm muharriri',
            'aspect_ratios' => [
                'label' => 'Nisbat',
            ],
        ],
    ],
    'radio' => [
        'boolean' => [
            'true' => 'Ha',
            'false' => 'Yo\'q',
        ],
    ],
    'select' => [
        'boolean' => [
            'true' => 'Ha',
            'false' => 'Yo\'q',
        ],
        'actions' => [
            'clear' => [
                'label' => 'Tanlovni tozalash',
            ],
            'create_option' => [
                'label' => 'Yangi',
                'modal' => [
                    'heading' => 'Yangi',
                    'actions' => [
                        'create' => [
                            'label' => 'Qo\'shish',
                        ],
                    ],
                ],
            ],
            'edit_option' => [
                'label' => 'Tahrirlash',
            ],
            'remove_option' => [
                'label' => ':label: olib tashlash',
            ],
        ],
        'error_message' => 'Ro\'yxat yuklanmadi. Qayta urining.',
        'no_options_message' => 'Variant yo\'q.',
        'no_search_results_message' => 'Topilmadi.',
        'placeholder' => 'Tanlang',
        'required_description' => 'Variantni tanlang.',
        'search_label' => 'Qidirish',
        'search_prompt' => 'Qidirish uchun yozing',
        'max_items_message' => 'Ko\'pi bilan :count ta.',
    ],
    'repeater' => [
        'reordering' => [
            'item' => 'Band',
            'position' => ':label, :count tadan :position-o\'rin',
            'moved' => ':label :position-o\'ringa ko\'chdi, jami :count ta',
        ],
        'columns' => [
            'actions' => [
                'label' => 'Amallar',
            ],
            'reorder' => [
                'label' => 'Tartib',
            ],
        ],
        'actions' => [
            'clone' => [
                'label' => 'Nusxalash',
            ],
            'move_down' => [
                'label' => 'Pastga',
            ],
            'move_up' => [
                'label' => 'Yuqoriga',
            ],
            'collapse_all' => [
                'label' => 'Hammasini yig\'ish',
            ],
            'expand_all' => [
                'label' => 'Hammasini yoyish',
            ],
        ],
    ],
    'rich_editor' => [
        'actions' => [
            'close_panel' => [
                'label' => 'Panelni yopish',
            ],
            'link' => [
                'label' => 'Havola',
                'modal' => [
                    'heading' => 'Havola',
                    'form' => [
                        'url' => [
                            'label' => 'Manzil',
                        ],
                        'should_open_in_new_tab' => [
                            'label' => 'Yangi oynada ochilsin',
                        ],
                    ],
                ],
            ],
            'text_color' => [
                'label' => 'Matn rangi',
                'modal' => [
                    'heading' => 'Matn rangi',
                    'form' => [
                        'color' => [
                            'label' => 'Rang',
                        ],
                        'custom_color' => [
                            'label' => 'Boshqa rang',
                        ],
                    ],
                ],
            ],
        ],
        'custom_blocks' => [
            'actions' => [
                'delete' => [
                    'label' => 'Blokni o\'chirish',
                ],
                'edit' => [
                    'label' => 'Blokni tahrirlash',
                ],
            ],
        ],
        'file_attachments_accepted_file_types_message' => 'Ruxsat etilgan turlar: :values.',
        'file_attachments_max_size_message' => 'Ko\'pi bilan :max KB.',
        'toolbar' => [
            'label' => 'Matn asboblari',
        ],
        'uploading_file_message' => 'Fayl yuklanmoqda...',
        'tools' => [
            'clear_formatting' => 'Formatni tozalash',
            'paragraph' => 'Oddiy matn',
            'h2' => '2-daraja sarlavha',
            'h3' => '3-daraja sarlavha',
            'h4' => '4-daraja sarlavha',
            'h5' => '5-daraja sarlavha',
            'h6' => '6-daraja sarlavha',
            'align_start' => 'Chapga tekislash',
            'align_center' => 'O\'rtaga tekislash',
            'align_end' => 'O\'ngga tekislash',
            'align_justify' => 'Ikki chetga tekislash',
            'bullet_list' => 'Belgili ro\'yxat',
            'italic' => 'Kursiv',
            'underline' => 'Tagi chizilgan',
            'horizontal_rule' => 'Ajratuvchi chiziq',
            'text_color' => 'Matn rangi',
            'grid' => 'Ustunlar',
            'grid_delete' => 'Ustunlarni o\'chirish',
            'table' => 'Jadval',
            'table_delete' => 'Jadvalni o\'chirish',
            'table_add_column_before' => 'Chapga ustun',
            'table_add_column_after' => 'O\'ngga ustun',
            'table_delete_column' => 'Ustunni o\'chirish',
            'table_add_row_before' => 'Yuqoriga qator',
            'table_add_row_after' => 'Pastga qator',
            'table_delete_row' => 'Qatorni o\'chirish',
            'table_merge_cells' => 'Kataklarni birlashtirish',
            'table_split_cell' => 'Katakni bo\'lish',
            'table_toggle_header_row' => 'Sarlavha qatori',
            'table_toggle_header_cell' => 'Sarlavha katagi',
        ],
    ],
    'tags_input' => [
        'actions' => [
            'delete' => [
                'label' => 'Olib tashlash',
            ],
        ],
        'tag_added' => 'Qo\'shildi: :tag',
        'tag_removed' => 'Olib tashlandi: :tag',
    ],
    'text_input' => [
        'actions' => [
            'copy' => [
                'label' => 'Nusxalash',
                'message' => 'Nusxalandi',
            ],
        ],
    ],
    'toggle_buttons' => [
        'required_description' => 'Kamida bittasini tanlang.',
    ],
];
