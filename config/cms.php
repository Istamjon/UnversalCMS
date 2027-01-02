<?php

return [
    'version' => '0.1.0',

    // Panel tili: foydalanuvchi o'zi tanlamaguncha
    'panel_locale' => env('APP_LOCALE', 'uz'),

    // Sozlamalardan o'qiladi, qarang: AppServiceProvider::applySettings()
    'timezone' => 'UTC',

    // Kontent turlari: URL old qismi va katalog sahifasi
    'types' => [
        'page' => ['prefix' => '', 'archive' => false],
        'post' => ['prefix' => 'blog', 'archive' => true],
        'case' => ['prefix' => 'cases', 'archive' => true],
        'vacancy' => ['prefix' => 'careers', 'archive' => true],
    ],

    // Sahifa manzili sifatida ishlatib bo'lmaydigan so'zlar
    'reserved' => ['admin', 'api', 'install', 'preview', 'search', 'uploads', 'themes', 'forms', 'livewire', 'sitemap', 'robots', 'up', 'css', 'js', 'fonts', 'cms', 'public', 'storage', 'vendor'],

    // Testlar uchun; odatda storage/app/installed.json borligi tekshiriladi
    'installed' => env('CMS_INSTALLED'),

    'image_widths' => [480, 960, 1600],
    'page_cache_ttl' => 600,
    'revisions_keep' => 30,
    'step_seconds' => 6,

    // Imzo tekshiriladigan ochiq kalit (ed25519, base64)
    'public_key' => is_file(base_path('cms-public.key')) ? trim((string) file_get_contents(base_path('cms-public.key'))) : '',

    'theme' => [
        'max_bytes' => 30 * 1024 * 1024,
        'max_files' => 1500,
    ],
];
