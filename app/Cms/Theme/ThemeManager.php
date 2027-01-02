<?php

namespace App\Cms\Theme;

use App\Cms\Languages;
use App\Cms\Settings;
use App\Models\Media;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;

class ThemeManager
{
    public function root(string $slug = ''): string
    {
        return base_path('themes'.($slug !== '' ? '/'.$slug : ''));
    }

    public function active(): string
    {
        $slug = (string) Settings::get('theme.active', 'default');

        return is_file($this->root($slug).'/theme.json') ? $slug : 'default';
    }

    /** @return array<string, mixed>|null */
    public function manifest(string $slug): ?array
    {
        $file = $this->root($slug).'/theme.json';
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return is_array($data) ? ['slug' => $slug] + $data : null;
    }

    /** @return array<string, array<string, mixed>> */
    public function all(): array
    {
        $out = [];
        foreach (glob($this->root().'/*', GLOB_ONLYDIR) ?: [] as $dir) {
            if ($manifest = $this->manifest(basename($dir))) {
                $out[basename($dir)] = $manifest;
            }
        }

        return $out;
    }

    /** Faol tema yo'q shablonni standart temadan oladi. */
    public function boot(): void
    {
        View::replaceNamespace('theme', array_values(array_unique([$this->root($this->active()).'/views', $this->root('default').'/views'])));
        $this->publish($this->active());
        if ($this->active() !== 'default') {
            $this->publish('default');
        }
    }

    public function publish(string $slug, bool $force = false): void
    {
        $from = $this->root($slug).'/assets';
        $to = public_path('themes/'.$slug);
        $stamp = $to.'/.version';
        $version = ($this->manifest($slug)['version'] ?? '0').'-'.config('cms.version');
        if (! $force && is_file($stamp) && file_get_contents($stamp) === $version) {
            return;
        }
        if (is_dir($from)) {
            File::deleteDirectory($to);
            File::copyDirectory($from, $to);
            foreach (['png', 'jpg', 'webp'] as $ext) {
                if (is_file($this->root($slug)."/screenshot.{$ext}")) {
                    File::copy($this->root($slug)."/screenshot.{$ext}", "{$to}/screenshot.{$ext}");
                }
            }
            File::put($stamp, $version);
        }
    }

    public function asset(string $file): string
    {
        $slug = is_file(public_path('themes/'.$this->active().'/'.$file)) ? $this->active() : 'default';

        return "/themes/{$slug}/{$file}?v=".rawurlencode((string) ($this->manifest($slug)['version'] ?? '0'));
    }

    /** @return list<array<string, mixed>> guruhlar ichidagi barcha maydonlar */
    public function fields(string $slug): array
    {
        return array_merge([], ...array_map(fn ($g) => $g['fields'] ?? [], $this->manifest($slug)['settings'] ?? []));
    }

    public function option(string $key, string $locale): mixed
    {
        $slug = $this->active();
        foreach ($this->fields($slug) as $field) {
            if (($field['key'] ?? null) !== $key) {
                continue;
            }
            $value = Settings::get("theme.{$slug}", [])[$key] ?? null;
            if (! empty($field['translatable'])) {
                $value = is_array($value) ? (($value[$locale] ?? '') ?: ($value[Languages::default()] ?? null)) : $value;
                $default = $field['default'] ?? null;
                $value = ($value === null || $value === '') ? (is_array($default) ? ($default[$locale] ?? reset($default)) : $default) : $value;
            } elseif ($value === null || $value === '') {
                $value = $field['default'] ?? null;
            }

            return ($field['type'] ?? '') === 'media' && $value ? Media::find($value) : $value;
        }

        return null;
    }
}
