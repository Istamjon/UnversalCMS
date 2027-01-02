<?php

namespace App\Cms\System;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Zaxira nusxa bosqichma-bosqich olinadi: har step() chaqiruvi bir necha soniya ishlaydi,
 * shuning uchun PHP vaqt limiti qisqa hostingda ham tugaydi.
 */
class BackupService
{
    private const ROWS = 200;

    private const PRIVATE = 'storage/app/private/';

    /** Zaxiraga kirmaydigan vaqtinchalik jadvallar */
    private const SKIP = ['cache', 'cache_locks', 'sessions', 'jobs', 'failed_jobs', 'job_batches'];

    public function dir(): string
    {
        $dir = storage_path('app/private/backups');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /** @return list<array{name:string,size:int,time:int}> */
    public function all(): array
    {
        $out = array_map(fn ($f) => ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)], glob($this->dir().'/*.zip') ?: []);
        usort($out, fn ($a, $b) => $b['time'] <=> $a['time']);

        return $out;
    }

    /**
     * Panel, jadval va yangilash bir vaqtda yozmasin: bitta fayl ustida bitta jarayon ishlaydi.
     *
     * @return mixed $work natijasi, band bo'lsa va kutilmasa null
     */
    private function alone(Closure $work, bool $wait = true): mixed
    {
        $lock = fopen($this->dir().'/lock', 'c');
        try {
            return flock($lock, LOCK_EX | ($wait ? 0 : LOCK_NB)) ? $work() : null;
        } finally {
            fclose($lock);
        }
    }

    /** @return array<string, mixed> */
    public function start(bool $withMedia, string $label = 'zaxira'): array
    {
        return $this->alone(fn () => $this->begin($withMedia, $label));
    }

    private function begin(bool $withMedia, string $label): array
    {
        $this->cancel(); // tashlab ketilgan nusxaning chala fayllari qolmasin
        $name = $label.'-'.now()->inSiteTime()->format('Y-m-d-His').'-'.bin2hex(random_bytes(3));
        $tables = $this->tables();
        $state = [
            'name' => $name, 'phase' => 'database', 'tables' => $tables, 'table' => 0, 'offset' => 0,
            'total' => count($tables), 'files' => [], 'file' => 0, 'media' => $withMedia, 'done' => false, 'started' => time(),
        ];
        File::put($this->dump($state), '');
        $this->save($state);

        return $state;
    }

    /** @return array<string, mixed>|null */
    public function current(): ?array
    {
        $file = $this->dir().'/current.json';

        return is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    }

    public function cancel(): void
    {
        if ($state = $this->current()) {
            File::delete([$this->dump($state), $this->dir()."/{$state['name']}.part", $this->dir().'/current.json']);
        }
    }

    /** Boshlangan nusxa necha soniyadan beri qimirlamagan. */
    public function idle(): int
    {
        $file = $this->dir().'/current.json';
        clearstatcache(true, $file);

        return is_file($file) ? time() - (int) filemtime($file) : 0;
    }

    /** Boshqa so'rov shu paytda ishlayotgan bo'lsa, holatni o'zgartirmay qaytaradi. @return array<string, mixed> */
    public function step(): array
    {
        return $this->alone(fn () => $this->advance(), wait: false) ?? $this->current() ?? throw new RuntimeException(__('Boshlangan zaxira yo\'q.'));
    }

    private function advance(): array
    {
        $state = $this->current() ?? throw new RuntimeException(__('Boshlangan zaxira yo\'q.'));
        $until = microtime(true) + (int) config('cms.step_seconds');

        if ($state['phase'] === 'database') {
            $state = $this->dumpTables($state, $until);
        } elseif ($state['phase'] === 'files') {
            $state = $this->addFiles($state, $until);
        }
        $this->save($state);
        if ($state['done']) {
            File::delete([$this->dir().'/current.json', $this->dump($state)]);
        }

        return $state;
    }

    public function percent(array $state): int
    {
        if ($state['done']) {
            return 100;
        }

        return $state['phase'] === 'database'
            ? (int) (50 * $state['table'] / max(1, $state['total']))
            : 50 + (int) (49 * $state['file'] / max(1, count($state['files'])));
    }

    private function dumpTables(array $state, float $until): array
    {
        $out = fopen($this->dump($state), 'ab');
        while ($state['table'] < $state['total'] && microtime(true) < $until) {
            $table = $state['tables'][$state['table']];
            if ($state['offset'] === 0) {
                $this->line($out, ['table' => $table, 'create' => $this->createSql($table)]);
            }
            $columns = Schema::getColumnListing($table);
            $query = DB::table($table);
            // Tartib bir xil bo'lmasa, bo'laklar orasida qator tushib qolishi mumkin.
            foreach (in_array('id', $columns, true) ? ['id'] : $columns as $column) {
                $query->orderBy($column);
            }
            $rows = $query->offset($state['offset'])->limit(self::ROWS)->get();
            foreach ($rows as $row) {
                $this->line($out, ['row' => array_map(fn ($v) => is_string($v) && ! mb_check_encoding($v, 'UTF-8') ? ['b64' => base64_encode($v)] : $v, (array) $row)]);
            }
            if ($rows->count() < self::ROWS) {
                $state['table']++;
                $state['offset'] = 0;
            } else {
                $state['offset'] += self::ROWS;
            }
        }
        fclose($out);

        if ($state['table'] >= $state['total']) {
            $state['phase'] = 'files';
            $state['files'] = ['@database'];
            if ($state['media']) {
                foreach (is_dir(public_path('uploads')) ? File::allFiles(public_path('uploads')) : [] as $file) {
                    $state['files'][] = 'public/uploads/'.str_replace('\\', '/', $file->getRelativePathname());
                }
                foreach (array_diff(array_map('basename', glob(base_path('themes/*'), GLOB_ONLYDIR) ?: []), ['default']) as $theme) {
                    foreach (File::allFiles(base_path('themes/'.$theme)) as $file) {
                        $state['files'][] = "themes/{$theme}/".str_replace('\\', '/', $file->getRelativePathname());
                    }
                }
                // Arizalarga biriktirilgan fayllar
                foreach (Storage::disk('local')->allFiles('forms') as $file) {
                    $state['files'][] = self::PRIVATE.$file;
                }
            }
        }

        return $state;
    }

    private function addFiles(array $state, float $until): array
    {
        $part = $this->dir()."/{$state['name']}.part";
        $zip = new ZipArchive;
        if ($zip->open($part, ZipArchive::CREATE) !== true) {
            throw new RuntimeException(__('Zaxira faylini yaratib bo\'lmadi.'));
        }
        $bytes = 0;
        $count = 0;
        while ($state['file'] < count($state['files']) && $bytes < 40 * 1024 * 1024 && $count < 1000 && microtime(true) < $until) {
            $name = $state['files'][$state['file']++];
            $path = match (true) {
                $name === '@database' => $this->dump($state),
                str_starts_with($name, self::PRIVATE) => Storage::disk('local')->path(substr($name, strlen(self::PRIVATE))),
                default => base_path($name),
            };
            if (! is_file($path)) {
                continue;
            }
            $entry = $name === '@database' ? 'database.jsonl' : $name;
            $zip->addFile($path, $entry);
            if ($name !== '@database') {
                $zip->setCompressionName($entry, ZipArchive::CM_STORE);
            }
            $bytes += filesize($path);
            $count++;
        }
        if (! $zip->close()) {
            throw new RuntimeException(__('Zaxiraga yozib bo\'lmadi. Diskda joy borligini tekshiring.'));
        }
        if ($state['file'] >= count($state['files'])) {
            rename($part, $this->dir()."/{$state['name']}.zip");
            $state['done'] = true;
        }

        return $state;
    }

    /** To'xtovsiz to'liq nusxa: yangilashdan oldin va konsolda ishlatiladi. */
    public function run(bool $withMedia, string $label = 'zaxira'): string
    {
        $state = $this->start($withMedia, $label);
        while (! $state['done']) {
            $state = $this->step();
        }

        return $this->dir()."/{$state['name']}.zip";
    }

    /** Bazani zaxira holatiga to'liq qaytaradi. */
    public function restoreDatabase(string $zipPath): void
    {
        $this->alone(fn () => $this->restore($zipPath));
    }

    private function restore(string $zipPath): void
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true || ! ($in = $zip->getStream('database.jsonl'))) {
            throw new RuntimeException(__('Zaxirada baza nusxasi topilmadi.'));
        }
        @set_time_limit(0);
        Schema::disableForeignKeyConstraints();
        try {
            foreach ($this->tables() as $table) {
                Schema::drop($table);
            }
            $table = null;
            $batch = [];
            $bytes = 0;
            $flush = function () use (&$table, &$batch, &$bytes) {
                $bytes = 0;
                if ($batch) {
                    DB::table($table)->insert($batch);
                    $batch = [];
                }
            };
            while (($line = fgets($in)) !== false) {
                $item = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
                if (isset($item['table'])) {
                    $flush();
                    $table = $item['table'];
                    foreach ($item['create'] as $sql) {
                        DB::statement($sql);
                    }

                    continue;
                }
                $batch[] = array_map(fn ($v) => is_array($v) ? base64_decode($v['b64']) : $v, $item['row']);
                $bytes += strlen($line);
                // Bitta so'rov hajmi ham cheklanadi: hostingda max_allowed_packet kichik bo'lishi mumkin
                if (count($batch) >= 50 || $bytes > 1048576) {
                    $flush();
                }
            }
            $flush();
        } finally {
            Schema::enableForeignKeyConstraints();
            fclose($in);
            $zip->close();
        }
    }

    /** @return list<string> */
    private function tables(): array
    {
        $prefix = DB::getTablePrefix();
        $names = array_column(Schema::getTables(Schema::getCurrentSchemaName()), 'name');
        if ($prefix !== '') {
            $names = array_map(fn ($n) => substr($n, strlen($prefix)), array_filter($names, fn ($n) => str_starts_with($n, $prefix)));
        }

        return array_values(array_filter($names, fn ($n) => ! str_starts_with($n, 'sqlite_') && ! in_array($n, self::SKIP, true)));
    }

    /** @return list<string> */
    private function createSql(string $table): array
    {
        $full = DB::getTablePrefix().$table;
        if (DB::getDriverName() === 'sqlite') {
            return array_column(DB::select('select sql from sqlite_master where tbl_name = ? and sql is not null order by type desc', [$full]), 'sql');
        }

        return [((array) DB::selectOne('show create table `'.str_replace('`', '``', $full).'`'))['Create Table']];
    }

    private function line($handle, array $data): void
    {
        if (fwrite($handle, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR)."\n") === false) {
            throw new RuntimeException(__('Diskka yozib bo\'lmadi.'));
        }
    }

    private function dump(array $state): string
    {
        return $this->dir()."/{$state['name']}.jsonl";
    }

    private function save(array $state): void
    {
        File::put($this->dir().'/current.json', json_encode($state), lock: true);
    }
}
