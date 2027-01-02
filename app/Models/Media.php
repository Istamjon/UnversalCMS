<?php

namespace App\Models;

use App\Cms\Media\MediaService;
use App\Cms\PageCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    protected $table = 'media';

    protected $guarded = [];

    protected $casts = ['variants' => 'array', 'alt' => 'array'];

    protected static function booted(): void
    {
        static::saved(fn () => PageCache::flush());
        static::deleted(fn () => PageCache::flush());
        static::deleted(fn (self $media) => app(MediaService::class)->deleteFiles($media));
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'folder_id');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }

    public function url(): string
    {
        return Storage::disk('media')->url($this->path);
    }

    public function thumb(): string
    {
        $variants = $this->variants ?? [];
        ksort($variants);

        return $variants ? Storage::disk('media')->url(reset($variants)) : $this->url();
    }

    public function srcset(): string
    {
        $variants = $this->variants ?? [];
        ksort($variants);

        return collect($variants)->map(fn ($path, $width) => Storage::disk('media')->url($path)." {$width}w")->implode(', ');
    }

    public function altFor(string $locale): string
    {
        return trim((string) ($this->alt[$locale] ?? ''));
    }

    /** @return array<string, mixed> */
    public function toApi(string $locale): array
    {
        return [
            'id' => $this->id,
            'url' => url($this->url()),
            'mime' => $this->mime,
            'width' => $this->width,
            'height' => $this->height,
            'alt' => $this->altFor($locale),
            'variants' => collect($this->variants ?? [])->map(fn ($path) => url(Storage::disk('media')->url($path)))->all(),
        ];
    }
}
