<?php

namespace Tests\Feature;

use App\Cms\Install\EnvFile;
use App\Cms\Media\MediaService;
use App\Cms\Panel\Preferences;
use App\Cms\System\Signer;
use App\Cms\System\UpdateService;
use App\Cms\Theme\ThemeInstaller;
use Dotenv\Dotenv;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class SystemTest extends TestCase
{
    private const THEME = ['theme.json' => '{"name":"Sinov","slug":"sinov","version":"1.0.0"}', 'views/page.blade.php' => '<h1>{{ $page->title }}</h1>'];

    private function zip(array $files, ?callable $also = null): string
    {
        $path = $this->tmp.'/'.bin2hex(random_bytes(4)).'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        foreach ($files as $name => $body) {
            $zip->addFromString($name, $body);
        }
        $also && $also($zip);
        $zip->close();

        return $path;
    }

    #[DataProvider('badThemes')]
    public function test_dangerous_theme_is_rejected(array $files): void
    {
        $this->expectException(RuntimeException::class);
        app(ThemeInstaller::class)->inspect($this->zip([...self::THEME, ...$files]));
    }

    public static function badThemes(): array
    {
        return [
            'yuqoriga chiqish' => [['../evil.php' => 'x']], 'windows yo\'li' => [['views\\..\\evil.php' => 'x']],
            'php fayl' => [['assets/shell.php' => 'x']], 'ikki kengaytma' => [['assets/a.php.txt' => 'x']],
            'htaccess' => [['assets/.htaccess' => 'x']], 'ildizdagi php' => [['index.php' => 'x']],
            'slug' => [['theme.json' => '{"name":"x","slug":"../x","version":"1"}']], 'default' => [['theme.json' => '{"name":"x","slug":"default","version":"1"}']],
            'yangi CMS kerak' => [['theme.json' => '{"name":"x","slug":"xx","version":"1","requires":"99.0"}']],
            'maydon turi' => [['theme.json' => '{"name":"x","slug":"xx","version":"1","settings":[{"fields":[{"key":"a","type":"eval"}]}]}']],
        ];
    }

    public function test_symlink_in_theme_is_rejected(): void
    {
        $zip = $this->zip(self::THEME, function (ZipArchive $z) {
            $z->addFromString('assets/link.css', '/etc/passwd');
            $z->setExternalAttributesName('assets/link.css', ZipArchive::OPSYS_UNIX, 0120777 << 16);
        });
        $this->expectExceptionMessage('symlink');
        app(ThemeInstaller::class)->inspect($zip);
    }

    public function test_theme_signature_is_checked(): void
    {
        $pair = sodium_crypto_sign_keypair();
        config(['cms.public_key' => base64_encode(sodium_crypto_sign_publickey($pair))]);
        $sig = app(Signer::class)->sign(Signer::canonical(array_map(fn ($b) => hash('sha256', $b), self::THEME)), base64_encode(sodium_crypto_sign_secretkey($pair)));
        $this->assertTrue(app(ThemeInstaller::class)->inspect($this->zip([...self::THEME, 'theme.sig' => $sig]))['signed']);
        $this->assertFalse(app(ThemeInstaller::class)->inspect($this->zip(self::THEME))['signed']);
        $this->expectExceptionMessage('imzosi mos kelmadi');
        app(ThemeInstaller::class)->inspect($this->zip([...self::THEME, 'views/page.blade.php' => 'boshqa', 'theme.sig' => $sig]));
    }

    public function test_update_package_is_checked(): void
    {
        $pair = sodium_crypto_sign_keypair();
        config(['cms.public_key' => base64_encode(sodium_crypto_sign_publickey($pair))]);
        $make = function (array $manifest, ?string $signed = null) use ($pair) {
            $json = json_encode(['product' => 'universal-cms', 'version' => '99.0.0', 'php' => '8.3.0', 'bytes' => 1, 'files' => [], ...$manifest]);

            return $this->zip(['cms-release.json' => $json, 'cms-release.sig' => app(Signer::class)->sign($signed ?? $json, base64_encode(sodium_crypto_sign_secretkey($pair)))]);
        };
        $updates = app(UpdateService::class);
        $this->assertSame('99.0.0', $updates->inspect($make([]))['version']);
        foreach (['imzosi' => $make([], 'boshqa'), 'yangiroq' => $make(['version' => '0.0.1']), 'PHP' => $make(['php' => '99.0']), 'boshqa dastur' => $make(['product' => 'x']), 'paketi emas' => $this->zip(['a' => 'b'])] as $message => $zip) {
            try {
                $updates->inspect($zip);
                $this->fail($message);
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    public function test_update_page_speaks_every_panel_language(): void
    {
        $php = fn (string $code) => Process::run([PHP_BINARY, '-r', $code, public_path('update.php')])->output();
        $texts = json_decode($php('ob_start(); require $argv[1]; ob_end_clean(); echo json_encode(CmsUpdater::TEXTS);'), true);
        $this->assertSame(array_keys(Preferences::LOCALES), array_keys($texts));
        $uz = Arr::dot($texts['uz']);
        foreach ($texts as $locale => $lines) {
            $lines = Arr::dot($lines);
            $this->assertSame(array_keys($uz), array_keys($lines));
            foreach ($lines as $key => $line) {
                $this->assertSame([substr_count($uz[$key], ':value'), substr_count($uz[$key], ':error')], [substr_count($line, ':value'), substr_count($line, ':error')], "{$locale}: {$key}");
            }
            $page = $php('$_GET["lang"] = "'.$locale.'"; require $argv[1];');
            $this->assertStringContainsString('<html lang="'.$locale.'">', $page);
            $this->assertStringContainsString($lines['ui.running'], $page);
            $denied = $php('$_SERVER["REQUEST_METHOD"] = "POST"; $_POST = ["token" => "x", "lang" => "'.$locale.'"]; require $argv[1];');
            $this->assertSame($lines['token'], json_decode($denied, true)['error']);
        }
        $this->assertStringContainsString('<html lang="ru">', $php('$_GET["lang"] = ["x"]; $_SERVER["HTTP_ACCEPT_LANGUAGE"] = "fr-FR,ru;q=0.9"; require $argv[1];'));
        preg_match_all("/->text\\('([a-z_]+)'/", file_get_contents(public_path('update.php')), $used);
        $this->assertSame([], array_diff($used[1], array_keys($texts['uz'])));
    }

    public function test_env_values_survive_quoting(): void
    {
        $file = $this->tmp.'/.env';
        file_put_contents($file, "A=1\n# B=\nC=old\n");
        $values = ['B' => 'p$a"s#s w\\1', 'C' => 'O\'zbek "Trans" ${A}', 'D' => '', 'E' => "x\nAPP_DEBUG=true"];
        EnvFile::write($file, $values);
        $read = Dotenv::parse((string) file_get_contents($file));
        $this->assertSame(['1', $values['B'], $values['C'], '', 'xAPP_DEBUG=true'], [$read['A'], $read['B'], $read['C'], $read['D'], $read['E']]);
        $this->assertArrayNotHasKey('APP_DEBUG', $read);
    }

    public function test_media_type_comes_from_content(): void
    {
        $fake = $this->tmp.'/x.jpg';
        file_put_contents($fake, '<?php echo 1;');
        try {
            app(MediaService::class)->store($fake, 'x.jpg');
            $this->fail('PHP fayl o\'tib ketdi');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
        $svg = $this->tmp.'/x.svg';
        file_put_contents($svg, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect width="5" height="5" onclick="x()"/></svg>');
        $clean = Storage::disk('media')->get(app(MediaService::class)->store($svg, 'x.svg')->path);
        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
    }
}
