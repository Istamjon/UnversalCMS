<?php

namespace App\Cms\System;

use App\Cms\Media\MediaService;

class Health
{
    public const EXTENSIONS = ['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'gd', 'hash', 'intl', 'json', 'mbstring', 'openssl', 'pcre', 'pdo', 'session', 'simplexml', 'tokenizer', 'xml', 'zip'];

    /** @return list<array{label:string,value:string,state:'ok'|'warn'|'bad',help:string}> */
    public function checks(): array
    {
        $memory = MediaService::bytes((string) ini_get('memory_limit'));
        $upload = min(MediaService::bytes((string) ini_get('upload_max_filesize')), MediaService::bytes((string) ini_get('post_max_size')) ?: PHP_INT_MAX);
        $time = (int) ini_get('max_execution_time');
        $missing = array_values(array_filter(self::EXTENSIONS, fn ($e) => ! extension_loaded($e)));
        $free = @disk_free_space(base_path());
        $row = fn ($label, $value, $state, $help = '') => compact('label', 'value', 'state', 'help');

        $rows = [
            $row('PHP versiyasi', PHP_VERSION, version_compare(PHP_VERSION, '8.3.0', '>=') ? 'ok' : 'bad', __('Kamida 8.3.')),
            $row('PHP kengaytmalari', $missing ? __('Yo\'q: :value', ['value' => implode(', ', $missing)]) : __('Hammasi bor'), $missing ? 'bad' : 'ok', __('Hosting panelida, PHP kengaytmalari bo\'limida yoqing.')),
            $row('Baza drayveri', extension_loaded('pdo_mysql') ? __('pdo_mysql bor') : __('pdo_mysql yo\'q'), extension_loaded('pdo_mysql') ? 'ok' : 'bad', __('MySQL va MariaDB uchun.')),
            $row('Xotira limiti', $memory > 0 ? (string) ini_get('memory_limit') : __('Cheksiz'), $memory > 0 && $memory < 128 * 1024 ** 2 ? 'bad' : 'ok', __('Kamida 128M.')),
            $row('Fayl yuklash limiti', $upload >= 1024 ** 2 ? __(':value MB', ['value' => round($upload / 1024 ** 2)]) : __(':count bayt', ['count' => $upload]), $upload < 8 * 1024 ** 2 ? 'warn' : 'ok', __('upload_max_filesize va post_max_size: kamida 8M.')),
            $row('Ishlash vaqti', $time === 0 ? __('Cheklanmagan') : __(':count soniya', ['count' => $time]), $time > 0 && $time < 30 ? 'warn' : 'ok', __('max_execution_time: kamida 30.')),
            $row('Imzo tekshiruvi', extension_loaded('sodium') ? __('sodium bor') : __('sodium yo\'q'), extension_loaded('sodium') ? 'ok' : 'warn', __('Yangilash va imzoli temalar uchun.')),
            $row('WebP', function_exists('imagewebp') ? __('Bor') : __('Yo\'q'), function_exists('imagewebp') ? 'ok' : 'warn', __('Rasmlarni siqish uchun.')),
            $row('Bo\'sh disk joyi', $free === false ? __('Aniqlab bo\'lmadi') : __(':value GB', ['value' => round($free / 1024 ** 3, 1)]), $free !== false && $free < 300 * 1024 ** 2 ? 'bad' : ($free === false ? 'warn' : 'ok'), __('Yangilash va zaxira uchun kamida 300 MB.')),
        ];
        foreach (['storage', 'bootstrap/cache', 'public/uploads', 'public/themes', 'themes'] as $dir) {
            $path = base_path($dir);
            is_dir($path) || @mkdir($path, 0755, true);
            $ok = is_dir($path) && is_writable($path);
            $rows[] = $row($dir, $ok ? __('Yozish mumkin') : __('Yozib bo\'lmaydi'), $ok ? 'ok' : 'bad', __('Yozish ruxsatini bering (755).'));
        }

        return $rows;
    }

    public function blocked(): bool
    {
        return in_array('bad', array_column($this->checks(), 'state'), true);
    }

    /** Jurnalning oxirgi qismi, katta fayl xotiraga to'liq olinmaydi. */
    public function logTail(int $bytes = 20000): string
    {
        $files = glob(storage_path('logs/*.log')) ?: [];
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
        if (! $files) {
            return '';
        }
        $handle = fopen($files[0], 'rb');
        fseek($handle, -min($bytes, filesize($files[0])), SEEK_END);
        $text = (string) stream_get_contents($handle);
        fclose($handle);
        // Faqat xabar satrlari: stek izlari ekranni to'ldirmaydi
        preg_match_all('/^\[\d{4}-.*$/m', mb_scrub($text), $m);

        return implode("\n", array_map(fn ($l) => mb_strimwidth($l, 0, 400, '...'), array_slice($m[0], -40)));
    }
}
