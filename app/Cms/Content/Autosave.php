<?php

namespace App\Cms\Content;

use App\Enums\EntryType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Saqlanmagan matnning zaxira nusxasi. Har foydalanuvchi, yozuv va til uchun bitta fayl.
 * Yozuvning o'ziga tegmaydi, shuning uchun nashrdagi sahifa yarim tayyor matn bilan almashib qolmaydi.
 */
class Autosave
{
    private const KEEP_DAYS = 14;

    private const MAX_BYTES = 3_000_000;

    public static function put(int $userId, EntryType $type, ?int $entryId, string $locale, array $data): bool
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false || strlen($json) > self::MAX_BYTES) {
            return false;
        }
        $disk = Storage::disk('local');
        foreach ($disk->files("autosave/{$userId}") as $file) {
            if ($disk->lastModified($file) < now()->subDays(self::KEEP_DAYS)->getTimestamp()) {
                $disk->delete($file);
            }
        }

        return $disk->put(self::path($userId, $type, $entryId, $locale), $json);
    }

    /**
     * Oldingi safar saqlanmay qolgan nusxani chetga oladi: yangi yozilayotgan matn uning ustiga tushmaydi.
     *
     * @return array{at: Carbon, data: array<string, mixed>}|null
     */
    public static function stash(int $userId, EntryType $type, ?int $entryId, string $locale): ?array
    {
        $disk = Storage::disk('local');
        $path = self::path($userId, $type, $entryId, $locale);
        if ($disk->exists($path)) {
            $disk->delete($path.'.eski');
            $disk->move($path, $path.'.eski');
        }

        return self::get($userId, $type, $entryId, $locale, true);
    }

    /** @return array{at: Carbon, data: array<string, mixed>}|null */
    public static function get(int $userId, EntryType $type, ?int $entryId, string $locale, bool $stashed = false): ?array
    {
        $disk = Storage::disk('local');
        $path = self::path($userId, $type, $entryId, $locale).($stashed ? '.eski' : '');
        $data = $disk->exists($path) ? json_decode((string) $disk->get($path), true) : null;

        return is_array($data) ? ['at' => Carbon::createFromTimestamp($disk->lastModified($path)), 'data' => $data] : null;
    }

    public static function forget(int $userId, EntryType $type, ?int $entryId, string $locale): void
    {
        $path = self::path($userId, $type, $entryId, $locale);
        Storage::disk('local')->delete([$path, $path.'.eski']);
    }

    private static function path(int $userId, EntryType $type, ?int $entryId, string $locale): string
    {
        return "autosave/{$userId}/{$type->value}-".($entryId ?? 'yangi').'-'.preg_replace('/[^A-Za-z0-9_-]/', '', $locale).'.json';
    }
}
