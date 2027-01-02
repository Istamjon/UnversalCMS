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
            throw new RuntimeException(__('ZIP faylni ochib bo\'lmadi.'));
        }
        $json = $zip->getFromName('cms-release.json');
        $signature = $zip->getFromName('cms-release.sig');
        $zip->close();
        if ($json === false || $signature === false) {
            throw new RuntimeException(__('Bu CMS yangilash paketi emas.'));
        }
        if (config('cms.public_key') === '') {
            throw new RuntimeException(__('cms-public.key fayli yo\'q, imzoni tekshirib bo\'lmaydi.'));
        }
        if (! $this->signer->verify($json, trim($signature))) {
            throw new RuntimeException(__('Paket imzosi mos kelmadi. U o\'rnatilmaydi.'));
        }
        $manifest = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (($manifest['product'] ?? '') !== 'universal-cms') {
            throw new RuntimeException(__('Bu boshqa dastur paketi.'));
        }
        if (version_compare($manifest['version'], config('cms.version'), '<=')) {
            throw new RuntimeException(__('Paketdagi versiya :value, sizda :value2 o\'rnatilgan. Faqat yangiroq versiyaga o\'tish mumkin.', ['value' => $manifest['version'], 'value2' => config('cms.version')]));
        }
        if (version_compare(PHP_VERSION, $manifest['php'], '<')) {
            throw new RuntimeException(__('Yangi versiya PHP :value ni talab qiladi, serverda :value2.', ['value' => $manifest['php'], 'value2' => PHP_VERSION]));
        }
        $free = @disk_free_space(base_path());
        if ($free !== false && $free < $manifest['bytes'] * 1.3) {
            throw new RuntimeException(__('Diskda joy yetmaydi: kamida :value MB bo\'sh bo\'lsin.', ['value' => round($manifest['bytes'] * 1.3 / 1048576)]));
        }
        foreach (['', 'public', 'themes', 'bootstrap', 'app', 'vendor', 'storage/framework'] as $path) {
            if (! is_writable(base_path($path))) {
                throw new RuntimeException(__('Yozish ruxsati yo\'q: :value. Hosting panelida ruxsatni tuzating.', ['value' => $path ?: 'CMS papkasi']));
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
        // Fayllar tayyorlanayotgan bosqichda sahifa yopilib qolsa, sayt abadiy yopiq qolmasin: hali hech narsa almashmagan.
        $file = dirname(__DIR__).'/app/private/updates/state.json';
        clearstatcache();
        if (is_file($file) && time() - filemtime($file) > 900 && (json_decode((string) file_get_contents($file), true)['phase'] ?? '') === 'extract') {
            @unlink(__FILE__);

            return;
        }
        http_response_code(503);
        header('Retry-After: 120');
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        exit('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>503</title><p style="font:18px/1.5 system-ui;max-width:30em;margin:20vh auto;padding:0 20px">Sayt yangilanmoqda, bir necha daqiqadan keyin qayting.<br>Сайт обновляется, зайдите через несколько минут.<br>The site is being updated, please come back in a few minutes.</p>');
        PHP);

        return request()->getBaseUrl().'/update.php?lang='.app()->getLocale().'#'.$token;
    }
}
