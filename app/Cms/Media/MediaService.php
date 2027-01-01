<?php

namespace App\Cms\Media;

use App\Models\Media;
use enshrined\svgSanitize\Sanitizer;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaService
{
    /** Ruxsat etilgan turlar: haqiqiy mime => kengaytma. Mijoz bergan nomga ishonilmaydi. */
    public const TYPES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/svg+xml' => 'svg',
        'application/pdf' => 'pdf', 'video/mp4' => 'mp4',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'application/zip' => 'zip',
    ];

    public function store(string $source, string $originalName, ?int $folderId = null): Media
    {
        $mime = (string) mime_content_type($source);
        $originalExt = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (in_array($mime, ['text/html', 'text/plain', 'text/xml', 'application/xml', 'image/svg'], true) && $originalExt === 'svg') {
            $mime = 'image/svg+xml';
        }
        if (in_array($mime, ['application/zip', 'application/octet-stream'], true) && in_array($originalExt, ['docx', 'xlsx', 'pptx'], true)) {
            $mime = array_search($originalExt, self::TYPES, true);
        }
        $ext = self::TYPES[$mime] ?? null;
        if (! $ext) {
            throw ValidationException::withMessages(['file' => "Bu fayl turi qabul qilinmaydi: {$mime}"]);
        }

        $base = Str::limit(Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'fayl', 60, '');
        $path = now()->format('Y/m').'/'.$base.'-'.Str::lower(Str::random(6)).'.'.$ext;
        $disk = Storage::disk('media');

        if ($ext === 'svg') {
            $sanitizer = new Sanitizer;
            $sanitizer->removeRemoteReferences(true);
            $clean = $sanitizer->sanitize((string) file_get_contents($source));
            if (! $clean) {
                throw ValidationException::withMessages(['file' => 'SVG faylni o\'qib bo\'lmadi.']);
            }
            $disk->put($path, $clean);
        } else {
            $stream = fopen($source, 'rb');
            $disk->put($path, $stream);
            is_resource($stream) && fclose($stream);
        }

        $media = new Media([
            'folder_id' => $folderId, 'user_id' => auth()->id(), 'name' => Str::limit(basename($originalName), 240, ''),
            'path' => $path, 'mime' => $mime, 'size' => $disk->size($path),
        ]);
        if (str_starts_with($mime, 'image/') && $ext !== 'svg' && ($size = @getimagesize($source))) {
            [$media->width, $media->height] = $size;
            $media->variants = $this->variants($source, $path, $mime, $size, $media);
        }
        $media->save();

        return $media;
    }

    /** @return array<int, string> kenglik => yo'l */
    private function variants(string $source, string $path, string $mime, array $size, Media $media): array
    {
        if ($mime === 'image/gif' || ! function_exists('imagewebp')) {
            return [];
        }
        [$width, $height] = $size;
        $widths = array_filter(config('cms.image_widths'), fn ($w) => $w < $width) ?: [$width];
        $largest = max($widths);

        // GD rasmni xotirada to'liq ochadi: bitta piksel taxminan 5 bayt.
        $need = ($width * $height + 2 * $largest * (int) ceil($height * $largest / $width)) * 5;
        $limit = self::bytes((string) ini_get('memory_limit'));
        if ($limit > 0 && memory_get_usage(true) + $need > $limit * 0.9) {
            $media->note = "Rasm juda katta ({$width}x{$height}), xotira yetmagani uchun kichik nusxalar yaratilmadi.";

            return [];
        }

        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($source),
            'image/png' => @imagecreatefrompng($source),
            'image/webp' => @imagecreatefromwebp($source),
            default => false,
        };
        if (! $image) {
            return [];
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $angle = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($source)['Orientation'] ?? 0] ?? 0;
            if ($angle) {
                $rotated = imagerotate($image, $angle, 0);
                if ($rotated) {
                    $image = $rotated;
                    if (abs($angle) === 90) {
                        [$media->width, $media->height] = [$height, $width];
                    }
                }
            }
        }
        imagepalettetotruecolor($image);

        $out = [];
        $disk = Storage::disk('media');
        rsort($widths);
        foreach ($widths as $target) {
            $target = min($target, imagesx($image));
            $copyHeight = max(1, (int) round(imagesy($image) * $target / imagesx($image)));
            $copy = imagecreatetruecolor($target, $copyHeight);
            imagealphablending($copy, false);
            imagesavealpha($copy, true);
            imagecopyresampled($copy, $image, 0, 0, 0, 0, $target, $copyHeight, imagesx($image), imagesy($image));
            $name = preg_replace('/\.\w+$/', "-{$target}.webp", $path);
            ob_start();
            $ok = imagewebp($copy, null, 82);
            $binary = ob_get_clean();
            if ($ok && $binary) {
                $disk->put($name, $binary);
                $out[$target] = $name;
            }
            $image = $copy; // keyingi kichik nusxa shu nusxadan olinadi, xotira tejaladi
        }

        return $out;
    }

    public function deleteFiles(Media $media): void
    {
        Storage::disk('media')->delete([$media->path, ...array_values($media->variants ?? [])]);
    }

    public static function bytes(string $value): int
    {
        $number = (int) $value;

        return match (strtolower(substr(trim($value), -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
