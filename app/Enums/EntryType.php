<?php

namespace App\Enums;

enum EntryType: string
{
    case Page = 'page';
    case Post = 'post';

    /** Til berilmasa, panelning joriy tilida. */
    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::Page => __('Sahifa', [], $locale),
            self::Post => __('Post', [], $locale),
        };
    }

    public function plural(): string
    {
        return match ($this) {
            self::Page => __('Sahifalar'),
            self::Post => __('Postlar'),
        };
    }

    public function prefix(): string
    {
        return (string) config("cms.types.{$this->value}.prefix");
    }

    public function hasArchive(): bool
    {
        return (bool) config("cms.types.{$this->value}.archive");
    }
}
