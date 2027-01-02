<?php

namespace App\Cms\Theme;

use App\Cms\System\Signer;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * ZIP temani tekshiradi va o'rnatadi. Blade shabloni PHP kod bajara oladi, shuning uchun tekshiruv
 * begona temani xavfsiz qilmaydi: imzosiz temani faqat bosh administrator ongli ravishda tasdiqlaydi.
 */
class ThemeInstaller
{
    private const ASSETS = ['css', 'js', 'mjs', 'map', 'json', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'ico', 'woff', 'woff2', 'ttf', 'otf', 'txt', 'md', 'mp4', 'webm'];

    public function __construct(private ThemeManager $themes, private Signer $signer) {}

    /** @return array{manifest: array<string,mixed>, files: array<string,int>, signed: bool, warnings: list<string>, slug: string} */
    public function inspect(string $zipPath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException(__('ZIP faylni ochib bo\'lmadi, u buzilgan bo\'lishi mumkin.'));
        }
        try {
            return $this->read($zip);
        } finally {
            $zip->close();
        }
    }

    private function read(ZipArchive $zip): array
    {
        if ($zip->numFiles > config('cms.theme.max_files')) {
            throw new RuntimeException(__('Temada fayllar soni juda ko\'p.'));
        }
        $names = [];
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = $stat['name'];
            if (str_contains($name, '\\') || str_contains($name, "\0") || str_starts_with($name, '/') || preg_match('~(^|/)\.\.?(/|$)|^[A-Za-z]:~', $name)) {
                throw new RuntimeException(__('Xavfli fayl yo\'li topildi: :value', ['value' => $name]));
            }
            if ($zip->getExternalAttributesIndex($i, $os, $attr) && $os === ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000) {
                throw new RuntimeException(__('ZIP ichida ramziy havola (symlink) bor: :value', ['value' => $name]));
            }
            $total += $stat['size'];
            if ($total > config('cms.theme.max_bytes')) {
                throw new RuntimeException(__('Tema hajmi juda katta.'));
            }
            if (! str_ends_with($name, '/') && ! str_starts_with($name, '__MACOSX/') && basename($name) !== '.DS_Store') {
                $names[$name] = $i;
            }
        }

        // Fayllar ZIP ildizida yoki bitta papka ichida bo'lishi mumkin.
        $prefix = '';
        if (! isset($names['theme.json'])) {
            $first = explode('/', (string) array_key_first($names))[0].'/';
            if (! isset($names[$first.'theme.json'])) {
                throw new RuntimeException(__('theme.json topilmadi.'));
            }
            $prefix = $first;
        }

        $files = [];
        $warnings = [];
        foreach ($names as $name => $index) {
            if (! str_starts_with($name, $prefix)) {
                throw new RuntimeException(__('Tema papkasidan tashqarida fayl bor: :value', ['value' => $name]));
            }
            $relative = substr($name, strlen($prefix));
            $this->checkFile($relative);
            if (str_ends_with($relative, '.blade.php') && preg_match('/<\?|@php\b|@inject\b|@use\b/i', (string) $zip->getFromIndex($index))) {
                $warnings[] = $relative.__(': shablonda PHP kod bor.');
            }
            $files[$relative] = $index;
        }
        // Windows va macOS fayl nomlarida katta-kichik harfni farqlamaydi.
        if (count(array_unique(array_map('strtolower', array_keys($files)))) !== count($files)) {
            throw new RuntimeException(__('Bir xil nomli fayllar bor.'));
        }

        $manifest = json_decode((string) $zip->getFromIndex($files['theme.json']), true);
        if (! is_array($manifest) || ! is_string($manifest['name'] ?? null) || ! is_string($manifest['version'] ?? null) || trim($manifest['name']) === '' || $manifest['version'] === ''
            || ! is_string($manifest['slug'] ?? '') || ! is_string($manifest['requires'] ?? '')) {
            throw new RuntimeException(__('theme.json ichida "name" va "version" bo\'lishi shart.'));
        }
        $slug = strtolower($manifest['slug'] ?? Str::slug($manifest['name']));
        if (! preg_match('/^[a-z0-9][a-z0-9\-]{1,40}$/', $slug) || $slug === 'default') {
            throw new RuntimeException(__('Tema slug\'i noto\'g\'ri yoki band: :value', ['value' => $slug]));
        }
        if (! empty($manifest['requires']) && version_compare(config('cms.version'), (string) $manifest['requires'], '<')) {
            throw new RuntimeException(__('Bu tema CMS :value yoki yangisini talab qiladi, sizda :value2.', ['value' => $manifest['requires'], 'value2' => config('cms.version')]));
        }
        $areas = $manifest['widgets'] ?? [];
        foreach (is_array($areas) ? $areas : [null] as $area => $name) {
            if (! preg_match('/^[a-z][a-z0-9_]{0,40}$/', (string) $area) || ! is_string($name)) {
                throw new RuntimeException(__('theme.json dagi vidjet joyi noto\'g\'ri: :value', ['value' => json_encode($area)]));
            }
        }
        foreach ($manifest['settings'] ?? [] as $group) {
            foreach ($group['fields'] ?? [] as $field) {
                if (! preg_match('/^[a-z][a-z0-9_]{0,60}$/', (string) ($field['key'] ?? '')) || ! in_array($field['type'] ?? '', ThemeForm::TYPES, true)) {
                    throw new RuntimeException(__('Sozlamalar sxemasida noto\'g\'ri maydon: :value', ['value' => json_encode($field['key'] ?? null)]));
                }
            }
        }

        $signed = false;
        if (isset($files['theme.sig'])) {
            $hashes = [];
            foreach ($files as $relative => $index) {
                if ($relative !== 'theme.sig') {
                    $hashes[$relative] = hash('sha256', (string) $zip->getFromIndex($index));
                }
            }
            if (! $this->signer->verify(Signer::canonical($hashes), trim((string) $zip->getFromIndex($files['theme.sig'])))) {
                throw new RuntimeException(__('Tema imzosi mos kelmadi. Fayllar o\'zgartirilgan, o\'rnatilmaydi.'));
            }
            $signed = true;
        }

        return compact('manifest', 'files', 'signed', 'warnings', 'slug');
    }

    private function checkFile(string $name): void
    {
        $ok = in_array($name, ['theme.json', 'theme.sig', 'README.md', 'LICENSE', 'LICENSE.txt'], true)
            || preg_match('~^screenshot\.(png|jpg|webp)$~', $name)
            || preg_match('~^views/[\w\-/]+\.blade\.php$~', $name)
            || (preg_match('~^assets/[\w\-./@ ]+$~', $name) && in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::ASSETS, true)
                // "x.php.txt" kabi ikki kengaytma ayrim serverlarda kod sifatida ishga tushadi
                && ! preg_match('~\.(php\d?|phtml|phar|pl|py|cgi|asp|aspx|jsp|sh|htaccess)(\.|$)~i', $name) && ! preg_match('~(^|/)\.~', $name));
        if (! $ok) {
            throw new RuntimeException(__('Temada ruxsat etilmagan fayl bor: :value', ['value' => $name]));
        }
    }

    public function install(string $zipPath, bool $allowUnsigned): string
    {
        $info = $this->inspect($zipPath);
        if (! $info['signed'] && ! $allowUnsigned) {
            throw new RuntimeException(__('Tema imzolanmagan. Manbasiga ishonsangiz, tasdiqlash belgisini qo\'ying.'));
        }
        $slug = $info['slug'];
        $target = $this->themes->root($slug);
        $stage = $this->themes->root('.stage-'.bin2hex(random_bytes(4)));

        $zip = new ZipArchive;
        $zip->open($zipPath);
        try {
            foreach ($info['files'] as $relative => $index) {
                File::ensureDirectoryExists(dirname($stage.'/'.$relative));
                File::put($stage.'/'.$relative, (string) $zip->getFromIndex($index));
            }
            $old = $this->themes->root('.old-'.$slug);
            File::deleteDirectory($old);
            if (is_dir($target) && ! @rename($target, $old)) {
                throw new RuntimeException(__('Eski tema papkasini almashtirib bo\'lmadi.'));
            }
            if (! @rename($stage, $target)) {
                is_dir($old) && @rename($old, $target);
                throw new RuntimeException(__('Tema papkasiga yozib bo\'lmadi.'));
            }
            File::deleteDirectory($old);
        } finally {
            $zip->close();
            File::deleteDirectory($stage);
        }
        $this->themes->publish($slug, force: true);

        return $slug;
    }

    public function delete(string $slug): void
    {
        if ($slug === 'default' || $slug === $this->themes->active() || ! array_key_exists($slug, $this->themes->all())) {
            throw new RuntimeException(__('Standart yoki faol temani o\'chirib bo\'lmaydi.'));
        }
        File::deleteDirectory($this->themes->root($slug));
        File::deleteDirectory(public_path('themes/'.$slug));
    }
}
