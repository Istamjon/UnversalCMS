<?php

namespace App\Enums;

use App\Cms\Settings;

enum EntryType: string
{
    case Page = 'page';
    case Post = 'post';
    case CaseStudy = 'case';
    case Job = 'vacancy';

    /** Til berilmasa, panelning joriy tilida. */
    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::Page => __('Sahifa', [], $locale),
            self::Post => __('Post', [], $locale),
            self::CaseStudy => __('Keys-stadi', [], $locale),
            self::Job => __('Vakansiya', [], $locale),
        };
    }

    public function plural(): string
    {
        return match ($this) {
            self::Page => __('Sahifalar'),
            self::Post => __('Postlar'),
            self::CaseStudy => __('Keys-stadilar'),
            self::Job => __('Vakansiyalar'),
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

    /** Faqat kerakli saytda yoqiladigan bo'limlar. O'chig'i panelda ham, saytda ham, API'da ham yo'qdek turadi. */
    public function isOptional(): bool
    {
        return in_array($this, [self::CaseStudy, self::Job], true);
    }

    public function enabled(): bool
    {
        return ! $this->isOptional() || in_array($this->value, (array) Settings::get('content.types', []), true);
    }

    /** Menyu yoki blokdagi bo'lim. O'chirilgan yoki noma'lumi o'rniga postlar chiqadi. */
    public static function archived(?string $value): self
    {
        $type = self::tryFrom((string) $value);

        return $type?->hasArchive() && $type->enabled() ? $type : self::Post;
    }

    /** @return list<self> */
    public static function active(): array
    {
        return array_values(array_filter(self::cases(), fn (self $t) => $t->enabled()));
    }

    /** Keyin yoqilgan bo'limning manzilini eski saytda oddiy sahifa egallagan bo'lishi mumkin: unda sahifa ochiladi. */
    public function yieldsToPage(): bool
    {
        return $this->isOptional();
    }
}
