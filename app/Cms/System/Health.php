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
            $row('PHP versiyasi', PHP_VERSION, version_compare(PHP_VERSION, '8.3.0', '>=') ? 'ok' : 'bad', 'Kamida 8.3 kerak.'),
            $row('PHP kengaytmalari', $missing ? 'Yo\'q: '.implode(', ', $missing) : 'Hammasi bor', $missing ? 'bad' : 'ok', 'Hosting panelida PHP kengaytmalari bo\'limidan yoqiladi.'),
            $row('Baza drayveri', extension_loaded('pdo_mysql') ? 'pdo_mysql bor' : 'pdo_mysql yo\'q', extension_loaded('pdo_mysql') ? 'ok' : 'bad', 'MySQL va MariaDB uchun kerak.'),
            $row('Xotira limiti', $memory > 0 ? (string) ini_get('memory_limit') : 'Cheksiz', $memory > 0 && $memory < 128 * 1024 ** 2 ? 'bad' : 'ok', 'Kamida 128M tavsiya qilinadi.'),
            $row('Fayl yuklash limiti', $upload >= 1024 ** 2 ? round($upload / 1024 ** 2).' MB' : $upload.' bayt', $upload < 8 * 1024 ** 2 ? 'warn' : 'ok', 'upload_max_filesize va post_max_size, kamida 8M qulay.'),
            $row('Ishlash vaqti', $time === 0 ? 'Cheklanmagan' : $time.' soniya', $time > 0 && $time < 30 ? 'warn' : 'ok', 'Kamida 30 soniya tavsiya qilinadi.'),
            $row('Imzo tekshiruvi', extension_loaded('sodium') ? 'sodium bor' : 'sodium yo\'q', extension_loaded('sodium') ? 'ok' : 'warn', 'Yangilanish va imzolangan temalar uchun kerak.'),
            $row('WebP', function_exists('imagewebp') ? 'Bor' : 'Yo\'q', function_exists('imagewebp') ? 'ok' : 'warn', 'Yengil rasm nusxalari uchun kerak.'),
            $row('Bo\'sh disk joyi', $free === false ? 'Aniqlab bo\'lmadi' : round($free / 1024 ** 3, 1).' GB', $free !== false && $free < 300 * 1024 ** 2 ? 'bad' : ($free === false ? 'warn' : 'ok'), 'Yangilash va zaxira uchun kamida 300 MB kerak.'),
        ];
        foreach (['storage', 'bootstrap/cache', 'public/uploads', 'public/themes', 'themes'] as $dir) {
            $path = base_path($dir);
            is_dir($path) || @mkdir($path, 0755, true);
            $ok = is_dir($path) && is_writable($path);
            $rows[] = $row($dir, $ok ? 'Yozish mumkin' : 'Yozib bo\'lmaydi', $ok ? 'ok' : 'bad', 'Papkaga yozish ruxsatini bering (odatda 755).');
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
