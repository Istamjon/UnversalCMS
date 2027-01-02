<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Editor = 'editor';
    case Author = 'author';
    case Seo = 'seo';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => __('Bosh administrator'),
            self::Admin => __('Administrator'),
            self::Editor => __('Muharrir'),
            self::Author => __('Muallif'),
            self::Seo => __('SEO mutaxassisi'),
        };
    }

    /** @return list<string> */
    public function abilities(): array
    {
        return match ($this) {
            self::SuperAdmin => ['content.view', 'content.edit', 'content.publish', 'content.delete', 'seo.edit', 'seo.manage', 'media.manage', 'structure.manage', 'forms.manage', 'submissions.manage', 'users.manage', 'settings.manage', 'system.manage'],
            self::Admin => ['content.view', 'content.edit', 'content.publish', 'content.delete', 'seo.edit', 'seo.manage', 'media.manage', 'structure.manage', 'forms.manage', 'submissions.manage', 'users.manage', 'settings.manage'],
            self::Editor => ['content.view', 'content.edit', 'content.publish', 'content.delete', 'seo.edit', 'media.manage', 'structure.manage', 'forms.manage', 'submissions.manage'],
            self::Author => ['content.view', 'content.own', 'media.upload'],
            self::Seo => ['content.view', 'seo.edit', 'seo.manage'],
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_column(array_map(fn (self $r) => ['v' => $r->value, 'l' => $r->label()], self::cases()), 'l', 'v');
    }
}
