<?php

namespace App\Cms\System;

use App\Cms\Forms\TelegramDelivery;
use App\Cms\Panel\Failures;
use App\Cms\Settings;
use App\Models\AuditLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Jadval bo'yicha zaxira. Cron kerak emas: vaqti kelgach, sayt yoki panelga kelgan so'rovlar uni bo'lak-bo'lak bajaradi.
 * Qachon olingani fayllarning o'zidan bilinadi, shuning uchun kesh tozalansa ham jadval adashmaydi.
 * Faqat o'zi olgan nusxalarni o'chiradi, qo'lda olingani va yangilash oldidan olingani turaveradi.
 */
class BackupSchedule
{
    public const LABEL = 'avto';

    /** Sayt vaqti bilan shu soatdan keyin: tunda tashrif kam. */
    public const HOUR = 3;

    public const DAYS = ['daily' => 1, 'weekly' => 7, 'monthly' => 30];

    public const MAX_KEEP = 30;

    /** Panelda tashlab ketilgan nusxa shuncha soniyadan keyin jadvalni to'sib turmaydi. */
    private const STALE = 3600;

    public static function every(): ?string
    {
        $every = Settings::get('backup.every');

        return isset(self::DAYS[$every]) ? $every : null;
    }

    public static function keep(): int
    {
        return min(self::MAX_KEEP, max(1, (int) Settings::get('backup.keep', 7)));
    }

    /** Keyingi nusxa vaqti. Hali olinmagan bo'lsa, hozir. O'chiq bo'lsa, null. */
    public static function next(): ?Carbon
    {
        if (! $every = static::every()) {
            return null;
        }
        $last = static::own()[0]['time'] ?? null;

        return $last ? Carbon::createFromTimestamp($last)->inSiteTime()->startOfDay()->addDays(self::DAYS[$every])->setHour(self::HOUR) : now();
    }

    /** Har so'rov boshida. Sayt sahifasi faqat javobni ajrata oladigan serverda ishlaydi, aks holda tashrifchi kutib qolardi. */
    public static function tick(): void
    {
        if (! static::every() || ! (TelegramDelivery::detached() || request()->is('admin', 'admin/*', 'livewire*'))) {
            return;
        }
        if (Cache::remember('cms.backup_next', 600, fn () => static::next()->timestamp) <= time() && ! Cache::has('cms.backup_wait')) {
            app()->terminating(fn () => static::run());
        }
    }

    /** Bitta bo'lak. Nusxa tugagunicha keyingi so'rovlar davom ettiradi. @return bool tugadimi */
    public static function run(): bool
    {
        $backups = app(BackupService::class);
        if (! Cache::add('cms.backup_busy', 1, 60)) {
            return false; // shu paytda boshqa so'rov ishlayapti
        }
        try {
            $current = $backups->current();
            if ($current && ! static::isOwn($current['name'])) {
                if ($backups->idle() < self::STALE) {
                    return false;
                }
                $current = null;
            }
            if (! $current) {
                if (static::next()?->isFuture()) {
                    return true;
                }
                static::checkSpace();
                $backups->start((bool) Settings::get('backup.media'), self::LABEL);
            }
            if (! $backups->step()['done']) {
                return false;
            }
            static::finish();

            return true;
        } catch (Throwable $e) {
            $backups->cancel();
            static::pause();
            Failures::record(Failures::BACKUP, $e->getMessage());
            Log::error('Avtomatik zaxira olinmadi: '.$e->getMessage());

            return true;
        } finally {
            Cache::forget('cms.backup_busy');
        }
    }

    /** Xato yoki bekor qilishdan keyin bir soat qayta urinilmaydi. */
    public static function pause(): void
    {
        Cache::put('cms.backup_wait', 1, 3600);
    }

    /** Eskilari faqat yangisi tayyor bo'lgandan keyin o'chadi. */
    public static function finish(): void
    {
        foreach (array_slice(static::own(), static::keep()) as $old) {
            @unlink(app(BackupService::class)->dir().'/'.$old['name']);
        }
        Cache::forget('cms.backup_next');
        Failures::clear(Failures::BACKUP);
        // So'rovni kim yuborgani muhim emas: nusxani tizim oldi
        AuditLog::create(['action' => 'backup.created', 'subject' => static::own()[0]['name'] ?? null]);
    }

    public static function isOwn(string $name): bool
    {
        return str_starts_with($name, self::LABEL.'-');
    }

    /** @return list<array{name: string, size: int, time: int}> yangisi birinchi */
    private static function own(): array
    {
        return array_values(array_filter(app(BackupService::class)->all(), fn (array $b) => static::isOwn($b['name'])));
    }

    /** Disk to'lib qolsa, saytning o'zi ham ishlamay qoladi. */
    private static function checkSpace(): void
    {
        $free = @disk_free_space(app(BackupService::class)->dir());
        $need = 2 * (static::own()[0]['size'] ?? 0) + 50 * 1024 ** 2;
        if ($free !== false && $free < $need) {
            throw new RuntimeException(__('Diskda joy yetmaydi: :value MB bo\'sh.', ['value' => (int) ($free / 1024 ** 2)]));
        }
    }
}
