<?php

namespace App\Cms\Forms;

use App\Cms\Media\MediaService;
use App\Models\FormSubmission;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Arizaga biriktirilgan fayllar. Ular public papkasida emas: faqat arizani ko'ra oladigan xodim yuklab oladi.
 * Ariza javobida {files: [{name, size, path}]} bo'lib turadi, ariza o'chirilsa fayllari ham o'chadi.
 */
class FormFiles
{
    public const KINDS = [
        'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'rtf', 'txt', 'csv'],
        'image' => ['jpg', 'jpeg', 'png', 'webp', 'heic'],
        'archive' => ['zip', 'rar', '7z'],
    ];

    public const SIZES = [1, 2, 5, 10, 20];

    public const MAX_COUNT = 5;

    /** Emailga shundan ko'pi biriktirilmaydi: ko'p pochta serverlari katta xatni qaytaradi. */
    private const MAIL_MAX = 10 * 1024 ** 2;

    private const DIR = 'forms';

    /** @return array<string, string> */
    public static function kinds(): array
    {
        return ['document' => __('Hujjat'), 'image' => __('Rasm'), 'archive' => __('Arxiv')];
    }

    /** @return list<string> */
    public static function extensions(array $field): array
    {
        return array_merge(...array_values(array_intersect_key(self::KINDS, array_flip($field['accept'] ?? [])) ?: [self::KINDS['document']]));
    }

    /** Maydon ostidagi izoh uchun: hamma kengaytma emas, odam taniydiganlari. @param list<string> $extensions */
    public static function brief(array $extensions): string
    {
        return strtoupper(implode(', ', array_intersect($extensions, ['pdf', 'docx', 'xlsx', 'pptx', 'jpg', 'png', 'webp', 'zip', 'rar'])));
    }

    public static function count(array $field): int
    {
        return min(self::MAX_COUNT, max(1, (int) ($field['count'] ?? 1)));
    }

    /** Bitta faylning eng katta hajmi, baytda. Hosting chegarasidan oshmaydi. */
    public static function limit(array $field): int
    {
        return min((int) ($field['size'] ?? 10) * 1024 ** 2, static::serverLimit());
    }

    public static function serverLimit(): int
    {
        return min(MediaService::bytes((string) ini_get('upload_max_filesize')) ?: PHP_INT_MAX, static::postLimit());
    }

    public static function postLimit(): int
    {
        return MediaService::bytes((string) ini_get('post_max_size')) ?: PHP_INT_MAX;
    }

    public static function megabytes(int $bytes): string
    {
        return rtrim(rtrim(number_format($bytes / 1024 ** 2, 1, '.', ''), '0'), '.');
    }

    /** @param Closure(string, array<string, mixed>=): string $t @return array{0: array<string, mixed>, 1: array<string, string>} qoidalar va xabarlar */
    public static function rules(array $field, Closure $t): array
    {
        $key = $field['key'];
        $list = static::extensions($field);
        $tooBig = $t('file_size', ['value' => static::megabytes(static::limit($field))]);
        $type = $t('file_type', ['value' => implode(', ', $list)]);

        return [
            [
                $key => [$field['required'] ? 'required' : 'nullable', 'array', 'max:'.static::count($field)],
                $key.'.*' => ['bail', 'file', 'max:'.intdiv(static::limit($field), 1024), 'extensions:'.implode(',', $list), fn (string $at, mixed $file, Closure $fail) => static::isHonest($file) || $fail($type)],
            ],
            [
                $key.'.required' => $t('file_required'), $key.'.max' => $t('file_count', ['value' => static::count($field)]),
                $key.'.*.uploaded' => $tooBig, $key.'.*.max' => $tooBig, $key.'.*.file' => $t('file_failed'), $key.'.*.extensions' => $type,
            ],
        ];
    }

    /** So'rovdagi qiymat: bitta fayl ham, ro'yxat ham bo'lishi mumkin. @return list<mixed> */
    public static function wrap(mixed $value): array
    {
        return array_values(array_filter(Arr::wrap($value), fn ($v) => $v !== null && $v !== ''));
    }

    /** Nomi rasm yoki hujjat, ichi esa sahifa yoki dastur bo'lgan fayl olinmaydi. */
    private static function isHonest(mixed $file): bool
    {
        if (! $file instanceof UploadedFile) {
            return false;
        }
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = (string) $file->getMimeType();

        return match (true) {
            $ext === 'pdf' => $mime === 'application/pdf',
            in_array($ext, self::KINDS['image'], true) => str_starts_with($mime, 'image/') && ! str_contains($mime, 'svg'),
            default => ! preg_match('~html|php|svg|javascript|executable|dosexec|msdownload|shellscript|x-elf|mach-binary~', $mime),
        };
    }

    /** @param list<UploadedFile> $files @return list<array{name: string, size: int, path: string}> */
    public static function store(array $files): array
    {
        return array_map(function (UploadedFile $file) {
            $name = trim((string) preg_replace('/[\x00-\x1f\x7f\/\\\\:*?"<>|\s]+/u', ' ', mb_scrub($file->getClientOriginalName()))) ?: 'fayl';

            // Diskda kengaytmasiz tasodifiy nom: papka ochilib qolsa ham, fayl dastur sifatida ishlamaydi
            return [
                'name' => Str::limit(trim(pathinfo($name, PATHINFO_FILENAME)), 120, '').'.'.strtolower($file->getClientOriginalExtension()), 'size' => (int) $file->getSize(),
                'path' => (string) $file->storeAs(self::DIR.'/'.date('Y-m'), Str::random(40), 'local'),
            ];
        }, $files);
    }

    /** @param list<array{name: string, size: int, path: string}> $files */
    public static function readable(array $files): string
    {
        return implode(', ', array_map(fn (array $f) => $f['name'].' ('.($f['size'] < 1024 ** 2 ? max(1, (int) round($f['size'] / 1024)).' KB' : static::megabytes($f['size']).' MB').')', $files));
    }

    /** @return list<array{name: string, size: int, path: string}> */
    public static function of(FormSubmission $s): array
    {
        return array_merge(...array_values(array_map(fn (array $d) => $d['files'] ?? [], $s->data ?? [])));
    }

    /** Xatga sig'adiganlari, diskdagi to'liq yo'li bilan. @return array<string, string> yo'l => nom */
    public static function forMail(FormSubmission $s): array
    {
        $out = [];
        $left = self::MAIL_MAX;
        foreach (static::of($s) as $file) {
            if (($left -= $file['size']) >= 0 && Storage::disk('local')->exists($file['path'])) {
                $out[Storage::disk('local')->path($file['path'])] = $file['name'];
            }
        }

        return $out;
    }

    public static function forget(FormSubmission $s): void
    {
        foreach (static::of($s) as $file) {
            Storage::disk('local')->delete($file['path']);
        }
    }
}
