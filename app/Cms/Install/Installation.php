<?php

namespace App\Cms\Install;

class Installation
{
    public static function lockFile(): string
    {
        return storage_path('app/installed.json');
    }

    public static function done(): bool
    {
        return (bool) (config('cms.installed') ?? is_file(static::lockFile()));
    }

    public static function lock(): void
    {
        file_put_contents(static::lockFile(), json_encode(['version' => config('cms.version'), 'installed_at' => date('c')]));
    }
}
