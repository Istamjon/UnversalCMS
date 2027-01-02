<?php

namespace App\Enums;

enum EntryType: string
{
    case Page = 'page';
    case Post = 'post';
    case CaseStudy = 'case';
    case Vacancy = 'vacancy';

    public function label(): string
    {
        return match ($this) {
            self::Page => 'Sahifa',
            self::Post => 'Post',
            self::CaseStudy => 'Keys-stadi',
            self::Vacancy => 'Vakansiya',
        };
    }

    public function plural(): string
    {
        return match ($this) {
            self::Page => 'Sahifalar',
            self::Post => 'Postlar',
            self::CaseStudy => 'Keys-stadilar',
            self::Vacancy => 'Vakansiyalar',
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
