<?php

use App\Cms\System\BackupService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

/**
 * CMS yangilagichi. Laravel'dan mustaqil: u almashtiradigan fayllarga tayanmaydi.
 * Har so'rov bitta qisqa bosqichni bajaradi va holatni storage/app/private/updates/state.json ga yozadi.
 * Kalit faqat admin panel yangilashni boshlaganda paydo bo'ladi; yo'qolsa, state.json ichida turadi.
 *
 * extract -> swap -> migrate -> check -> finish -> done
 * xatoda:    rollback -> restore -> failed
 */
final class CmsUpdater
{
    /** Bu joylarga yangilash hech qachon tegmaydi */
    private const KEEP = '~^(\.env|storage(/|$)|public/uploads(/|$)|public/themes(/|$)|themes/(?!default(/|$))|bootstrap/cache(/|$)|cms-release\.)~';

    /** Lang fayllari ham almashadi, shuning uchun matnlar shu yerda. "ui" ni brauzerdagi skript ko'rsatadi. */
    public const TEXTS = [
        'uz' => [
            'no_answer' => 'Bosqich javobsiz qoldi: :value',
            'rollback_error' => 'Qaytarishda xato: :value',
            'state' => 'Holat faylini yozib bo\'lmadi.',
            'unsafe' => 'Paketda xavfli yo\'l bor: :value',
            'stale' => 'Yangilash uzoq to\'xtab qoldi. Uni admin paneldan qaytadan boshlang.',
            'zip' => 'Yangilash ZIP fayli ochilmadi.',
            'changed' => 'Paket tekshiruvdan keyin o\'zgargan.',
            'damaged' => 'Fayl buzilgan: :value',
            'folder' => 'Papka yaratilmadi: :value',
            'write' => 'Diskka yozib bo\'lmadi: :value',
            'move' => 'Almashtirib bo\'lmadi: :value',
            'migration' => 'Baza o\'zgarishi bajarilmadi: :value',
            'page' => 'Yangi versiyada :value sahifasi ochilmadi.',
            'version' => 'Fayllar almashgani bilan versiya o\'zgarmadi.',
            'token' => 'Yangilash topilmadi yoki kalit noto\'g\'ri.',
            'ui' => [
                'title' => 'CMS yangilash',
                'running' => 'CMS yangilanmoqda',
                'progress' => 'Yangilash jarayoni',
                'keep' => 'Sahifani yopmang.',
                'back' => 'Admin panelga qaytish',
                'extract' => 'Fayllar tayyorlanmoqda.',
                'swap' => 'Fayllar almashtirilmoqda.',
                'migrate' => 'Baza yangilanmoqda.',
                'check' => 'Sayt tekshirilmoqda.',
                'finish' => 'Tugatilmoqda.',
                'rollback' => 'Xato chiqdi, eski versiya qaytarilmoqda.',
                'restore' => 'Baza qaytarilmoqda.',
                'missing' => 'Yangilash topilmadi',
                'missing_text' => 'Yangilashni admin paneldagi "Yangilash" bo\'limidan boshlang.',
                'silent' => 'Server javob bermayapti',
                'silent_text' => 'Sahifani yangilang. Qaytarish to\'xtagan joyidan davom etadi.',
                'done' => 'Yangilandi',
                'done_text' => 'Endi :value versiya ishlayapti.',
                'failed' => 'Yangilanmadi, eski versiya tiklandi',
                'failed_text' => 'Sayt :value versiyada ishlayapti. Sabab: :error',
                'stuck' => 'Qo\'lda tekshirish kerak',
                'stuck_text' => ':error Zaxira nusxa storage/app/private/backups papkasida.',
            ],
        ],
        'ru' => [
            'no_answer' => 'Этап остался без ответа: :value',
            'rollback_error' => 'Ошибка при возврате: :value',
            'state' => 'Не удалось записать файл состояния.',
            'unsafe' => 'В пакете есть опасный путь: :value',
            'stale' => 'Обновление слишком долго стояло. Запустите его заново из админ-панели.',
            'zip' => 'Не удалось открыть ZIP с обновлением.',
            'changed' => 'Пакет изменился после проверки.',
            'damaged' => 'Файл повреждён: :value',
            'folder' => 'Не удалось создать папку: :value',
            'write' => 'Не удалось записать на диск: :value',
            'move' => 'Не удалось заменить: :value',
            'migration' => 'Не удалось изменить базу: :value',
            'page' => 'В новой версии не открылась страница :value.',
            'version' => 'Файлы заменены, но версия не изменилась.',
            'token' => 'Обновление не найдено или ключ неверный.',
            'ui' => [
                'title' => 'Обновление CMS',
                'running' => 'CMS обновляется',
                'progress' => 'Ход обновления',
                'keep' => 'Не закрывайте страницу.',
                'back' => 'Вернуться в админ-панель',
                'extract' => 'Готовим файлы.',
                'swap' => 'Заменяем файлы.',
                'migrate' => 'Обновляем базу.',
                'check' => 'Проверяем сайт.',
                'finish' => 'Завершаем.',
                'rollback' => 'Произошла ошибка, возвращаем старую версию.',
                'restore' => 'Восстанавливаем базу.',
                'missing' => 'Обновление не найдено',
                'missing_text' => 'Запустите обновление в админ-панели, в разделе «Обновление».',
                'silent' => 'Сервер не отвечает',
                'silent_text' => 'Обновите страницу. Возврат продолжится с того же места.',
                'done' => 'Обновлено',
                'done_text' => 'Теперь работает версия :value.',
                'failed' => 'Обновить не удалось, старая версия восстановлена',
                'failed_text' => 'Сайт работает на версии :value. Причина: :error',
                'stuck' => 'Нужна ручная проверка',
                'stuck_text' => ':error Резервная копия лежит в папке storage/app/private/backups.',
            ],
        ],
        'en' => [
            'no_answer' => 'This stage did not respond: :value',
            'rollback_error' => 'Error while rolling back: :value',
            'state' => 'Could not write the state file.',
            'unsafe' => 'The package contains an unsafe path: :value',
            'stale' => 'The update was paused for too long. Start it again from the admin panel.',
            'zip' => 'Could not open the update ZIP file.',
            'changed' => 'The package changed after it was checked.',
            'damaged' => 'Damaged file: :value',
            'folder' => 'Could not create the folder: :value',
            'write' => 'Could not write to disk: :value',
            'move' => 'Could not replace: :value',
            'migration' => 'Could not change the database: :value',
            'page' => 'This page did not open in the new version: :value.',
            'version' => 'The files were replaced, but the version did not change.',
            'token' => 'The update was not found, or the key is wrong.',
            'ui' => [
                'title' => 'CMS update',
                'running' => 'Updating the CMS',
                'progress' => 'Update progress',
                'keep' => 'Keep this page open.',
                'back' => 'Back to the admin panel',
                'extract' => 'Preparing files.',
                'swap' => 'Replacing files.',
                'migrate' => 'Updating the database.',
                'check' => 'Checking the site.',
                'finish' => 'Finishing.',
                'rollback' => 'Something went wrong. Restoring the old version.',
                'restore' => 'Restoring the database.',
                'missing' => 'Update not found',
                'missing_text' => 'Start the update from the "Update" section of the admin panel.',
                'silent' => 'The server is not responding',
                'silent_text' => 'Reload the page. The rollback will continue from where it stopped.',
                'done' => 'Updated',
                'done_text' => 'Version :value is now running.',
                'failed' => 'The update failed and the old version was restored',
                'failed_text' => 'The site is running version :value. Reason: :error',
                'stuck' => 'This needs a manual check',
                'stuck_text' => ':error The backup is in the storage/app/private/backups folder.',
            ],
        ],
    ];

    public array $state = [];

    public function __construct(private string $root, private string $locale = 'uz')
    {
        $file = $this->dir().'/state.json';
        $this->state = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
    }

    /** Panel tilni manzilda beradi; manzilsiz ochilsa, brauzer tili olinadi. */
    public static function locale(): string
    {
        $wanted = $_POST['lang'] ?? $_GET['lang'] ?? null;
        $browser = preg_split('/[,;\-\s]+/', strtolower((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''))) ?: [];
        foreach ([$wanted, ...$browser] as $code) {
            if (is_string($code) && isset(self::TEXTS[$code])) {
                return $code;
            }
        }

        return 'uz';
    }

    private function text(string $key, string $value = ''): string
    {
        return str_replace(':value', $value, self::TEXTS[$this->locale][$key]);
    }

    private function dir(): string
    {
        return $this->root.'/storage/app/private/updates';
    }

    public function allowed(string $token): bool
    {
        return $token !== '' && ! empty($this->state['token']) && hash_equals($this->state['token'], $token);
    }

    public function run(string $action): array
    {
        $lock = fopen($this->dir().'/lock', 'c');
        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            return $this->view(); // Oldingi so'rov hali ishlayapti
        }
        $file = $this->dir().'/state.json';
        $this->state = json_decode((string) file_get_contents($file), true);
        @set_time_limit(300);
        ignore_user_abort(true);
        try {
            if ($action === 'rollback' && in_array($this->state['phase'], ['extract', 'swap', 'migrate', 'check'], true)) {
                $this->fail($this->text('no_answer', $this->state['phase']));
            } else {
                match ($this->state['phase']) {
                    'extract' => $this->extract(),
                    'swap' => $this->swap(),
                    'migrate' => $this->migrate(),
                    'check' => $this->check(),
                    'finish' => $this->finish(),
                    'rollback' => $this->rollback(),
                    'restore' => $this->restore(),
                    default => null,
                };
            }
        } catch (Throwable $e) {
            if (in_array($this->state['phase'], ['rollback', 'restore'], true)) {
                $this->state['error'] .= ' | '.$this->text('rollback_error', $e->getMessage());
                $this->state['stuck'] = true;
            } elseif ($this->state['phase'] !== 'finish') {
                $this->fail($e->getMessage());
            }
        }
        $this->save();
        flock($lock, LOCK_UN);

        return $this->view();
    }

    public function view(): array
    {
        $s = $this->state;
        $percent = match ($s['phase']) {
            'extract' => 5 + (int) (60 * $s['index'] / max(1, $s['count'] ?? 1)),
            'swap' => 70, 'migrate' => 80, 'check' => 90, 'finish' => 96, default => 100,
        };

        return ['phase' => $s['phase'], 'percent' => $percent, 'from' => $s['from'], 'to' => $s['to'], 'error' => $s['error'] ?? null, 'stuck' => $s['stuck'] ?? false];
    }

    private function save(): void
    {
        $file = $this->dir().'/state.json';
        if (file_put_contents($file.'.tmp', json_encode($this->state, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)) === false || ! rename($file.'.tmp', $file)) {
            throw new RuntimeException($this->text('state'));
        }
    }

    private function fail(string $message): void
    {
        $this->state['error'] = $message;
        $this->state['phase'] = 'rollback';
    }

    /** Yo'lni almashtiriladigan eng kichik qismga keltiradi. Tegilmaydigan fayl uchun null. */
    private function unit(string $path): ?string
    {
        if (preg_match('~(^|/)\.\.?(/|$)|\\\\|\0|^/|^[A-Za-z]:~', $path)) {
            throw new RuntimeException($this->text('unsafe', $path));
        }
        if (preg_match(self::KEEP, $path)) {
            return null;
        }
        $parts = explode('/', $path);

        return in_array($parts[0], ['public', 'themes', 'bootstrap'], true) ? $parts[0].'/'.($parts[1] ?? '') : $parts[0];
    }

    private function extract(): void
    {
        // Uzoq to'xtab qolgan yangilashda sayt o'zi ochilgan: shundan keyin zaxira eski, davom etib bo'lmaydi.
        if (! is_file($this->root.'/storage/framework/maintenance.php')) {
            throw new RuntimeException($this->text('stale'));
        }
        $zip = new ZipArchive;
        if ($zip->open($this->state['zip']) !== true) {
            throw new RuntimeException($this->text('zip'));
        }
        $json = (string) $zip->getFromName('cms-release.json');
        if (! hash_equals($this->state['manifest'], hash('sha256', $json))) {
            throw new RuntimeException($this->text('changed'));
        }
        $files = json_decode($json, true)['files'];
        $names = array_keys($files);
        $this->state['count'] = count($names);
        $until = microtime(true) + $this->state['step'];
        $stage = $this->dir().'/stage/';
        while ($this->state['index'] < count($names) && microtime(true) < $until) {
            $name = $names[$this->state['index']++];
            if ($this->unit($name) === null) {
                continue;
            }
            $body = $zip->getFromName($name);
            if ($body === false || ! hash_equals($files[$name], hash('sha256', $body))) {
                throw new RuntimeException($this->text('damaged', $name));
            }
            $target = $stage.$name;
            if (! is_dir(dirname($target)) && ! mkdir(dirname($target), 0755, true) && ! is_dir(dirname($target))) {
                throw new RuntimeException($this->text('folder', dirname($name)));
            }
            if (file_put_contents($target, $body) !== strlen($body)) {
                throw new RuntimeException($this->text('write', $name));
            }
        }
        $zip->close();
        if ($this->state['index'] >= count($names)) {
            $units = array_values(array_unique(array_filter(array_map(fn ($n) => $this->unit($n), $names))));
            // Yangilagichning o'zi oxirida almashadi: qolgan bosqichlarni shu nusxa tugatadi.
            $this->state['units'] = array_values(array_diff($units, ['public/update.php']));
            $this->state['phase'] = 'swap';
        }
    }

    private function swap(): void
    {
        foreach ($this->state['units'] as $unit) {
            $current = $this->root.'/'.$unit;
            $old = $this->dir().'/old/'.$unit;
            $new = $this->dir().'/stage/'.$unit;
            // Jurnal amaldan oldin yoziladi: jarayon o'rtada uzilsa ham qaytarish mumkin.
            $this->state['moves'][] = ['unit' => $unit, 'had' => file_exists($current)];
            $this->save();
            if (file_exists($current)) {
                is_dir(dirname($old)) || mkdir(dirname($old), 0755, true);
                $this->move($current, $old);
            }
            $this->move($new, $current);
        }
        $this->clearCompiled();
        $this->state['phase'] = 'migrate';
    }

    /** Windows'da papka bir lahza band bo'lishi mumkin, shuning uchun qayta uriniladi. */
    private function move(string $from, string $to): void
    {
        for ($i = 0; $i < 8; $i++) {
            if (@rename($from, $to)) {
                return;
            }
            usleep(250000);
        }
        throw new RuntimeException($this->text('move', str_replace($this->root.'/', '', $from).' ('.(error_get_last()['message'] ?? '').')'));
    }

    private function clearCompiled(): void
    {
        foreach ([...(glob($this->root.'/bootstrap/cache/*.php') ?: []), ...(glob($this->root.'/storage/framework/views/*.php') ?: [])] as $file) {
            @unlink($file);
        }
        clearstatcache();
        function_exists('opcache_reset') && @opcache_reset();
    }

    private function boot(): Application
    {
        defined('LARAVEL_START') || define('LARAVEL_START', microtime(true));
        require_once $this->root.'/vendor/autoload.php';

        return require $this->root.'/bootstrap/app.php';
    }

    private function migrate(): void
    {
        $app = $this->boot();
        $kernel = $app->make(Kernel::class);
        $kernel->bootstrap();
        // Shu belgidan keyin xato bo'lsa, faqat fayllar emas, baza ham qaytariladi.
        $this->state['migrated'] = true;
        $this->save();
        if ($kernel->call('migrate', ['--force' => true]) !== 0) {
            throw new RuntimeException($this->text('migration', trim($kernel->output())));
        }
        $kernel->call('cache:clear');
        $this->state['phase'] = 'check';
    }

    private function check(): void
    {
        $app = $this->boot();
        $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
        $kernel->bootstrap();
        foreach (['/admin/login' => 400, '/' => 500] as $path => $limit) {
            $response = $kernel->handle(Request::create(rtrim((string) $app['config']->get('app.url'), '/').$path));
            if ($response->getStatusCode() >= $limit) {
                throw new RuntimeException($this->text('page', "{$path} ({$response->getStatusCode()})"));
            }
        }
        if ($app['config']->get('cms.version') !== $this->state['to']) {
            throw new RuntimeException($this->text('version'));
        }
        $this->state['phase'] = 'finish';
    }

    /** Sayt ishlayapti; tozalash xatosi yangilashni bekor qilmaydi. */
    private function finish(): void
    {
        $fresh = $this->dir().'/stage/public/update.php';
        if (is_file($fresh)) {
            @copy($fresh, __FILE__);
        }
        @unlink($this->root.'/storage/framework/maintenance.php');
        $this->closeUp('done');
    }

    private function rollback(): void
    {
        foreach (array_reverse($this->state['moves']) as $move) {
            $current = $this->root.'/'.$move['unit'];
            $old = $this->dir().'/old/'.$move['unit'];
            if (file_exists($old)) {
                if (file_exists($current)) {
                    $trash = $this->dir().'/stage/.trash-'.bin2hex(random_bytes(4));
                    is_dir(dirname($trash)) || mkdir(dirname($trash), 0755, true);
                    $this->move($current, $trash);
                }
                $this->move($old, $current);
            } elseif (! $move['had'] && file_exists($current)) {
                $this->move($current, $this->dir().'/stage/.trash-'.bin2hex(random_bytes(4)));
            }
        }
        $this->clearCompiled();
        $this->state['moves'] = [];
        $this->state['phase'] = 'restore';
    }

    private function restore(): void
    {
        if (! empty($this->state['migrated'])) {
            $app = $this->boot();
            $kernel = $app->make(Kernel::class);
            $kernel->bootstrap();
            $app->setLocale($this->locale);
            $app->make(BackupService::class)->restoreDatabase($this->state['backup']);
            $kernel->call('cache:clear');
        }
        @unlink($this->root.'/storage/framework/maintenance.php');
        $this->closeUp('failed');
    }

    private function closeUp(string $phase): void
    {
        $this->state['phase'] = $phase;
        file_put_contents($this->dir().'/history.log', date('c')." {$this->state['from']} -> {$this->state['to']}: {$phase} ".str_replace("\n", ' ', (string) $this->state['error'])."\n", FILE_APPEND);
        $this->save();
        $this->remove($this->dir().'/stage');
        $this->remove($this->dir().'/old');
        if ($phase === 'done') {
            @unlink($this->state['zip']);
        }
    }

    private function remove(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $item) {
            $item->isDir() && ! $item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($dir);
    }
}

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

$locale = CmsUpdater::locale();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    ini_set('display_errors', '0');
    ob_start();
    $updater = new CmsUpdater(dirname(__DIR__), $locale);
    $ok = $updater->allowed((string) ($_POST['token'] ?? ''));
    $data = $ok ? $updater->run((string) ($_POST['action'] ?? 'next')) : ['error' => CmsUpdater::TEXTS[$locale]['token']];
    while (ob_get_level()) {
        ob_end_clean();
    }
    http_response_code($ok ? 200 : 403);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
$t = CmsUpdater::TEXTS[$locale]['ui'];
?>
<!doctype html>
<html lang="<?= $locale ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $t['title'] ?></title>
<style>:root{color-scheme:light dark;--t:#16213f;--m:#56648a;--bg:#f9fafe;--p:#2a6ac6}@media(prefers-color-scheme:dark){:root{--t:#eef2fb;--m:#a5b2d0;--bg:#0a1228;--p:#8fbaf4}}body{margin:0;background:var(--bg);color:var(--t);font:16px/1.55 system-ui,"Segoe UI",sans-serif}main{max-width:34rem;margin:18vh auto;padding:0 20px}h1{font-size:1.7rem;line-height:1.2;margin:0 0 .75rem}p{color:var(--m);overflow-wrap:anywhere}progress{width:100%;height:10px;accent-color:var(--p)}a{color:var(--p);font-weight:600}</style></head>
<body><main><h1 id="h"><?= $t['running'] ?></h1><progress id="b" aria-label="<?= $t['progress'] ?>" max="100" value="0"></progress><p id="m" role="status"><?= $t['keep'] ?></p><p id="l" hidden><a href="admin"><?= $t['back'] ?></a></p></main>
<script>
(async () => {
    const $ = (i) => document.getElementById(i), token = location.hash.slice(1);
    const lang = document.documentElement.lang, t = <?= json_encode($t, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const put = (text, value, error = '') => text.replace(':value', () => value).replace(':error', () => error);
    const end = (title, text) => { $('h').textContent = title; $('m').textContent = text; $('b').hidden = true; $('l').hidden = false; };
    if (!token) return end(t.missing, t.missing_text);
    let broken = 0, action = 'next';
    for (;;) {
        let d = null, status = 0;
        try {
            const r = await fetch('update.php', { method: 'POST', body: new URLSearchParams({ token, action, lang }) });
            status = r.status; d = await r.json(); broken = 0; action = 'next';
        } catch { broken++; }
        if (status === 403) return end(t.missing, d?.error || '');
        if (!d) {
            // Javob uch marta kelmasa, bosqich serverda yiqilyapti: eski versiyaga qaytamiz.
            if (broken >= 3) action = 'rollback';
            if (broken >= 8) return end(t.silent, t.silent_text);
            await new Promise((r) => setTimeout(r, 1500)); continue;
        }
        $('b').value = d.percent;
        if (d.phase === 'done') return end(t.done, put(t.done_text, d.to));
        if (d.phase === 'failed') return end(t.failed, put(t.failed_text, d.from, d.error));
        if (d.stuck) return end(t.stuck, put(t.stuck_text, '', d.error));
        $('m').textContent = (t[d.phase] || '') + ' ' + t.keep;
        await new Promise((r) => setTimeout(r, 150));
    }
})();
</script></body></html>
