<?php

namespace App\Cms\Media;

use App\Cms\Settings;
use App\Models\Media;
use Closure;
use enshrined\svgSanitize\Sanitizer;
use GdImage;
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
            throw ValidationException::withMessages(['file' => __('Bu fayl turi qabul qilinmaydi: :mime', ['mime' => $mime])]);
        }

        $base = Str::limit(Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'fayl', 60, '');
        $path = now()->format('Y/m').'/'.$base.'-'.Str::lower(Str::random(6)).'.'.$ext;
        $disk = Storage::disk('media');

        if ($ext === 'svg') {
            $sanitizer = new Sanitizer;
            $sanitizer->removeRemoteReferences(true);
            $clean = $sanitizer->sanitize((string) file_get_contents($source));
            if (! $clean) {
                throw ValidationException::withMessages(['file' => __('SVG faylni o\'qib bo\'lmadi.')]);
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
            $media->variants = $this->optimize($source, $path, $mime, $size, $media);
        }
        $media->save();

        return $media;
    }

    /** Saytda ishlatiladigan rasm kengliklari. @return list<int> */
    public static function widths(): array
    {
        $default = config('cms.image_widths');
        $widths = array_map(fn ($key, $i) => (int) (Settings::get($key) ?: $default[$i]), ['media.small', 'media.medium', 'media.large'], [0, 1, 2]);
        sort($widths);

        return array_values(array_unique($widths));
    }

    /** Mavjud rasmni hozirgi sozlamalar bo'yicha qayta ishlaydi. */
    public function rebuild(Media $media): void
    {
        $disk = Storage::disk('media');
        if (! $media->isImage() || $media->mime === 'image/svg+xml' || ! $disk->exists($media->path) || ! ($size = @getimagesize($disk->path($media->path)))) {
            return;
        }
        $old = array_values($media->variants ?? []);
        $variants = $this->optimize($disk->path($media->path), $media->path, $media->mime, $size, $media, false);
        if ($variants === []) {
            return; // xotira yetmadi: eski nusxalar joyida qoladi
        }
        $disk->delete(array_values(array_diff($old, $variants)));
        $media->variants = $variants;
        unset($media->note);
        $media->saveQuietly();
    }

    /**
     * Asl rasmni kichraytiradi va siqadi, kichik WebP nusxalar yaratadi.
     *
     * @param  bool  $compress  asl faylni qayta siqish; eski rasmlarda sifat har safar tushmasin uchun o'chiq
     * @return array<int, string> kenglik => yo'l
     */
    private function optimize(string $source, string $path, string $mime, array $size, Media $media, bool $compress = true): array
    {
        if ($mime === 'image/gif' || ! function_exists('imagewebp') || ! Settings::get('media.optimize', true)) {
            return [];
        }
        [$width, $height] = $size;
        $max = (int) Settings::get('media.max_width', 2560);
        $quality = (int) Settings::get('media.quality', 82);
        $top = min($width, max($max, ...self::widths()));

        // GD rasmni xotirada to'liq ochadi: bitta piksel taxminan 5 bayt.
        $need = ($width * $height + 2 * $top * (int) ceil($height * $top / $width)) * 5;
        $limit = self::bytes((string) ini_get('memory_limit'));
        if ($limit > 0 && memory_get_usage(true) + $need > $limit * 0.9) {
            $media->note = __('Rasm juda katta (:width × :height), xotira yetmagani uchun siqilmadi.', ['width' => $width, 'height' => $height]);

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
            if ($angle && ($rotated = imagerotate($image, $angle, 0))) {
                $image = $rotated;
            }
        }
        imagepalettetotruecolor($image);

        $disk = Storage::disk('media');
        $shrink = imagesx($image) > $max;
        if ($shrink) {
            $image = $this->resize($image, $max);
        }
        if ($shrink || ($compress && $mime !== 'image/png')) {
            imagesavealpha($image, true);
            $binary = $this->encode(fn () => match ($mime) {
                'image/jpeg' => imagejpeg($image, null, $quality),
                'image/png' => imagepng($image, null, 9),
                default => imagewebp($image, null, $quality),
            });
            if ($binary !== '' && ($shrink || strlen($binary) < $disk->size($path))) {
                $disk->put($path, $binary);
                $media->size = strlen($binary);
            }
        }
        [$media->width, $media->height] = [imagesx($image), imagesy($image)];

        $out = [];
        $widths = array_filter(self::widths(), fn ($w) => $w < $media->width) ?: [$media->width];
        rsort($widths);
        foreach ($widths as $target) {
            $image = $this->resize($image, $target); // keyingi kichik nusxa shu nusxadan olinadi, xotira tejaladi
            $name = preg_replace('/\.\w+$/', "-{$target}.webp", $path);
            $binary = $this->encode(fn () => imagewebp($image, null, $quality));
            if ($binary !== '') {
                $disk->put($name, $binary);
                $out[$target] = $name;
            }
        }

        return $out;
    }

    private function resize(GdImage $image, int $width): GdImage
    {
        $width = min($width, imagesx($image));
        $height = max(1, (int) round(imagesy($image) * $width / imagesx($image)));
        $copy = imagecreatetruecolor($width, $height);
        imagealphablending($copy, false);
        imagesavealpha($copy, true);
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $copy;
    }

    private function encode(Closure $write): string
    {
        ob_start();
        $ok = $write();
        $binary = (string) ob_get_clean();

        return $ok ? $binary : '';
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
