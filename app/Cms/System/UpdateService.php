<?php

namespace App\Cms\System;

use App\Cms\PageCache;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

/**
 * Yangilash paketini tekshiradi va ishni public/update.php ga topshiradi.
 * Almashtirishni Laravel'ning o'zi bajara olmaydi: uning vendor papkasi ham almashadi.
 */
class UpdateService
{
    public function __construct(private Signer $signer) {}

    public function dir(): string
    {
        $dir = storage_path('app/private/updates');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /** Katta ZIP brauzerdan o'tmasa, shu papkaga FTP orqali qo'yiladi. @return array<string, string> */
    public function uploaded(): array
    {
        $files = array_map('basename', glob($this->dir().'/*.zip') ?: []);

        return array_combine($files, $files);
    }

    /** @return array{version: string, manifest: array<string, mixed>, hash: string} */
    public function inspect(string $zipPath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('ZIP faylni ochib bo\'lmadi.');
        }
        $json = $zip->getFromName('cms-release.json');
        $signature = $zip->getFromName('cms-release.sig');
        $zip->close();
        if ($json === false || $signature === false) {
            throw new RuntimeException('Bu CMS yangilash paketi emas.');
        }
        if (config('cms.public_key') === '') {
            throw new RuntimeException('cms-public.key fayli yo\'q, imzoni tekshirib bo\'lmaydi.');
        }
        if (! $this->signer->verify($json, trim($signature))) {
            throw new RuntimeException('Paket imzosi mos kelmadi. U o\'rnatilmaydi.');
        }
        $manifest = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (($manifest['product'] ?? '') !== 'universal-cms') {
            throw new RuntimeException('Bu boshqa dastur paketi.');
        }
        if (version_compare($manifest['version'], config('cms.version'), '<=')) {
            throw new RuntimeException("Paketdagi versiya {$manifest['version']}, sizda ".config('cms.version').' o\'rnatilgan. Faqat yangiroq versiyaga o\'tish mumkin.');
        }
        if (version_compare(PHP_VERSION, $manifest['php'], '<')) {
            throw new RuntimeException("Yangi versiya PHP {$manifest['php']} ni talab qiladi, serverda ".PHP_VERSION.'.');
        }
        $free = @disk_free_space(base_path());
        if ($free !== false && $free < $manifest['bytes'] * 1.3) {
            throw new RuntimeException('Diskda joy yetmaydi: kamida '.round($manifest['bytes'] * 1.3 / 1048576).' MB bo\'sh bo\'lsin.');
        }
        foreach (['', 'public', 'themes', 'bootstrap', 'app', 'vendor', 'storage/framework'] as $path) {
            if (! is_writable(base_path($path))) {
                throw new RuntimeException('Yozish ruxsati yo\'q: '.($path ?: 'CMS papkasi').'. Hosting panelida ruxsatni tuzating.');
            }
        }

        return ['version' => $manifest['version'], 'manifest' => $manifest, 'hash' => hash('sha256', $json)];
    }

    /** Zaxira tayyor bo'lgach chaqiriladi. Sayt shu paytdan "yangilanmoqda" holatiga o'tadi. @return string yangilash sahifasi manzili */
    public function handOver(string $zipPath, string $backup): string
    {
        $info = $this->inspect($zipPath);
        $token = bin2hex(random_bytes(24));
        $state = [
            'token' => $token, 'expires' => time() + 7200, 'zip' => $zipPath, 'manifest' => $info['hash'],
            'from' => config('cms.version'), 'to' => $info['version'], 'backup' => $backup,
            'phase' => 'extract', 'index' => 0, 'moves' => [], 'error' => null, 'step' => (int) config('cms.step_seconds'),
        ];
        File::deleteDirectory($this->dir().'/stage');
        File::deleteDirectory($this->dir().'/old');
        File::put($this->dir().'/state.json', json_encode($state, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), lock: true);
        PageCache::flush();
        File::put(storage_path('framework/maintenance.php'), <<<'PHP'
        <?php
        http_response_code(503);
        header('Retry-After: 120');
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        exit('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>503</title><p style="font:18px/1.5 system-ui;max-width:30em;margin:20vh auto;padding:0 20px">Sayt yangilanmoqda, bir necha daqiqadan keyin qayting.<br>Сайт обновляется, зайдите через несколько минут.<br>The site is being updated, please come back in a few minutes.</p>');
        PHP);

        return request()->getBaseUrl().'/update.php#'.$token;
    }
}
