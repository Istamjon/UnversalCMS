<?php

namespace App\Cms\System;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Finder\Finder;
use ZipArchive;

/** Bitta ZIP ikki ishga yaraydi: hostingga ochib o'rnatish va admin paneldan yangilash. */
class ReleaseBuilder
{
    private const PATHS = ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'storage', 'themes/default', 'vendor',
        '.env.example', '.htaccess', 'artisan', 'cms-public.key', 'composer.json', 'composer.lock', 'index.php', 'README.md'];

    /** Foydalanuvchi ma'lumoti va kesh paketga kirmaydi; "!" bo'sh papkani saqlab turadigan fayllar. */
    private const SKIP = '~^(storage/|public/uploads/|public/themes/|bootstrap/cache/).*(?<!/\.gitignore|uploads/\.htaccess)$|(^|/)\.git(/|$)|^vendor/[^/]+/[^/]+/(tests?|docs|\.github)/|^public/storage~i';

    public function __construct(private Signer $signer) {}

    public function build(string $out, string $privateKey, ?string $root = null): int
    {
        $root ??= base_path();
        if (is_dir($root.'/vendor/phpunit')) {
            throw new RuntimeException('vendor ichida ishlab chiqish kutubxonalari bor. Avval composer install --no-dev ni ishga tushiring.');
        }
        $files = [];
        foreach (self::PATHS as $path) {
            if (is_file("{$root}/{$path}")) {
                $files[$path] = "{$root}/{$path}";
            } elseif (is_dir("{$root}/{$path}")) {
                foreach (Finder::create()->files()->in("{$root}/{$path}")->ignoreDotFiles(false)->ignoreVCS(false) as $file) {
                    $name = $path.'/'.str_replace('\\', '/', $file->getRelativePathname());
                    if (! preg_match(self::SKIP, $name)) {
                        $files[$name] = $file->getPathname();
                    }
                }
            }
        }
        ksort($files);
        $manifest = ['product' => 'universal-cms', 'version' => config('cms.version'), 'php' => '8.3.0', 'bytes' => array_sum(array_map('filesize', $files)),
            'files' => array_map(fn ($f) => hash_file('sha256', $f), $files)];
        $json = json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        File::ensureDirectoryExists(dirname($out));
        File::delete($out);
        $zip = new ZipArchive;
        if ($zip->open($out, ZipArchive::CREATE) !== true) {
            throw new RuntimeException('ZIP yaratilmadi: '.$out);
        }
        foreach ($files as $name => $path) {
            $zip->addFile($path, $name);
        }
        $zip->addFromString('cms-release.json', $json);
        $zip->addFromString('cms-release.sig', $this->signer->sign($json, $privateKey));
        if (! $zip->close()) {
            throw new RuntimeException('ZIP yozilmadi.');
        }

        return count($files);
    }
}
