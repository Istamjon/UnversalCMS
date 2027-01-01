<?php

namespace Tests;

use App\Cms\Content\EntryService;
use App\Cms\Languages;
use App\Cms\Settings;
use App\Enums\EntryType;
use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\Language;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/cms-test-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->tmp.'/app/private');
        $this->app->useStoragePath($this->tmp);
        Storage::fake('media');
        Cache::flush();

        foreach (['uz' => 'uz-Latn', 'ru' => 'ru', 'en' => 'en'] as $code => $hreflang) {
            Language::create(['code' => $code, 'name' => strtoupper($code), 'hreflang' => $hreflang, 'is_default' => $code === 'uz', 'sort' => 0]);
        }
        Settings::put(['site.title' => ['uz' => 'Sinov'], 'site.timezone' => 'Asia/Tashkent', 'site.mode' => 'blade', 'theme.active' => 'default']);
        Languages::flush();
        AppServiceProvider::applySettings();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    protected function user(string $role = 'super_admin', array $extra = []): User
    {
        static $n = 0;

        return User::create(['name' => 'U'.++$n, 'email' => "u{$n}@example.com", 'password' => 'Parol-12345', 'role' => $role, 'is_active' => true, ...$extra]);
    }

    protected function write(User $user, array $data = [], ?Entry $entry = null, string $locale = 'uz', string $type = 'page', array $shared = []): EntryTranslation
    {
        return app(EntryService::class)->save($user, EntryType::from($type), $entry, $locale, $shared, ['title' => 'Sarlavha', 'status' => 'published', 'blocks' => [], 'seo' => [], ...$data]);
    }
}
