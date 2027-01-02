<?php

namespace App\Cms\Install;

use RuntimeException;

class EnvFile
{
    /** Birinchi so'rovda .env yaratiladi, kalit har o'rnatishda boshqacha bo'ladi. */
    public static function ensure(string $base): void
    {
        $env = $base.'/.env';
        if (is_file($env) || getenv('APP_KEY') || ! is_file($base.'/.env.example')) {
            return;
        }
        $content = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), (string) file_get_contents($base.'/.env.example'));
        if (@file_put_contents($env, $content, LOCK_EX) === false) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            exit("CMS papkasiga yozib bo'lmadi: {$base}\nPapkaga yozish ruxsatini bering (odatda 755) va sahifani yangilang.");
        }
        @chmod($env, 0600);
    }

    /** @param array<string, string> $values */
    public static function write(string $file, array $values): void
    {
        $content = (string) file_get_contents($file);
        foreach ($values as $key => $value) {
            $line = $key.'='.static::quote((string) $value);
            $count = 0;
            $content = preg_replace_callback('/^#?\s*'.preg_quote($key, '/').'=.*$/m', fn () => $line, $content, 1, $count);
            if (! $count) {
                $content = rtrim($content)."\n".$line."\n";
            }
        }
        $temp = $file.'.tmp';
        if (file_put_contents($temp, $content, LOCK_EX) === false || ! (@rename($temp, $file) || @copy($temp, $file))) {
            throw new RuntimeException('.env fayliga yozib bo\'lmadi.');
        }
        @unlink($temp);
        @chmod($file, 0600);
    }

    private static function quote(string $value): string
    {
        $value = str_replace(["\r", "\n", "\0"], '', $value);
        if ($value === '' || preg_match('~^[A-Za-z0-9_./:@+\-]+$~', $value)) {
            return $value;
        }

        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"';
    }
}
