<?php

namespace Tests\Feature;

use App\Cms\Install\Installation;
use App\Cms\Panel\Preferences;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InstallLocaleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cms.installed' => false]);
    }

    public function test_every_language_has_the_same_texts(): void
    {
        $uz = Arr::dot(require lang_path('uz/install.php'));
        foreach (['ru', 'en'] as $locale) {
            $texts = Arr::dot(require lang_path("$locale/install.php"));
            $this->assertSame(array_keys($uz), array_keys($texts));
            foreach ($uz as $key => $text) {
                preg_match_all('/:[a-z]+/', $text, $a);
                preg_match_all('/:[a-z]+/', $texts[$key], $b);
                $this->assertEqualsCanonicalizing($a[0], $b[0], "$locale: $key");
            }
        }
    }

    public function test_every_used_text_exists(): void
    {
        $code = implode('', array_map(File::get(...), [app_path('Http/Controllers/InstallController.php'), app_path('Cms/Install/EnvFile.php'), ...File::glob(resource_path('views/install/*.blade.php'))]));
        preg_match_all("/__\\('(install\\.[a-z_.]+)'/", $code, $keys);
        $this->assertGreaterThan(40, count(array_unique($keys[1])));
        foreach (array_unique($keys[1]) as $key) {
            $this->assertTrue(Lang::hasForLocale($key, 'uz'), $key);
        }
    }

    #[DataProvider('browsers')]
    public function test_language_is_picked(string $query, ?string $cookie, string $browser, string $expected): void
    {
        $this->assertFalse(Installation::done());
        $cookie && $this->withCookie(Preferences::COOKIE, $cookie);
        $this->get('/install'.$query, ['Accept-Language' => $browser])->assertOk()
            ->assertSee('<html lang="'.$expected.'">', false)
            ->assertSee(trans('install.hosting', locale: $expected))
            ->assertSee(trans('PHP versiyasi', locale: $expected))
            ->assertCookie(Preferences::COOKIE, $expected);
    }

    public static function browsers(): array
    {
        return [
            'brauzer tili' => ['', null, 'ru-RU,ru;q=0.9,en;q=0.8', 'ru'],
            'notanish til' => ['', null, 'fr-FR', 'uz'],
            'cookie brauzerdan ustun' => ['', 'en', 'ru', 'en'],
            'tanlov hammasidan ustun' => ['?lang=uz', 'en', 'ru', 'uz'],
            'noto\'g\'ri tanlov' => ['?lang=../x', null, 'en-US', 'en'],
        ];
    }

    public function test_errors_follow_the_chosen_language(): void
    {
        foreach (['uz', 'ru', 'en'] as $locale) {
            $this->postJson('/install/database', ['lang' => $locale, 'db_host' => 'a b', 'db_port' => 99999, 'db_user' => 'u'])->assertStatus(422)
                ->assertJsonPath('errors.db_host.0', trans('install.validation.regex', locale: $locale))
                ->assertJsonPath('errors.db_port.0', trans('install.validation.between', ['min' => 1, 'max' => 65535], $locale))
                ->assertJsonPath('errors.db_name.0', trans('install.validation.required', locale: $locale));
            $this->postJson('/install/database', ['lang' => $locale, 'db_host' => '127.0.0.1', 'db_port' => 1, 'db_name' => 'x', 'db_user' => 'u'])
                ->assertStatus(422)->assertExactJson(['ok' => false, 'message' => trans('install.errors.host', locale: $locale)]);
        }
    }
}
