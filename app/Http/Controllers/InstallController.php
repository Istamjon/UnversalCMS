<?php

namespace App\Http\Controllers;

use App\Cms\Install\DemoContent;
use App\Cms\Install\EnvFile;
use App\Cms\Install\Installation;
use App\Cms\Languages;
use App\Cms\Settings;
use App\Cms\System\Health;
use App\Enums\Role;
use App\Models\Language;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use PDO;
use PDOException;
use Throwable;

class InstallController extends Controller
{
    public const LANGUAGES = [
        'uz' => ['name' => 'O\'zbekcha', 'hreflang' => 'uz-Latn'],
        'ru' => ['name' => 'Русский', 'hreflang' => 'ru'],
        'en' => ['name' => 'English', 'hreflang' => 'en'],
        'oz' => ['name' => 'Ўзбекча', 'hreflang' => 'uz-Cyrl'],
        'kk' => ['name' => 'Қазақша', 'hreflang' => 'kk'],
        'tr' => ['name' => 'Türkçe', 'hreflang' => 'tr'],
        'de' => ['name' => 'Deutsch', 'hreflang' => 'de'],
    ];

    public function index(Request $request, Health $health)
    {
        return response()->view('install.index', [
            'checks' => $health->checks(), 'blocked' => $health->blocked(), 'languages' => self::LANGUAGES,
            'timezones' => timezone_identifiers_list(), 'base' => $request->getBaseUrl(),
        ])->header('Cache-Control', 'no-store');
    }

    public function database(Request $request)
    {
        $data = $this->databaseInput($request);
        if ($error = $this->probe($data)) {
            return response()->json(['ok' => false, 'message' => $error], 422);
        }

        return response()->json(['ok' => true, 'message' => 'Bazaga ulandi.']);
    }

    /** @return array<string, string> */
    private function databaseInput(Request $request): array
    {
        $data = Validator::make($request->all(), [
            'db_host' => ['required', 'string', 'max:190', 'regex:/^[A-Za-z0-9_.:\-]+$/'],
            'db_port' => ['required', 'integer', 'between:1,65535'],
            'db_name' => ['required', 'string', 'max:64', 'regex:/^[^`\x00;\/\\\\]+$/'],
            'db_user' => ['required', 'string', 'max:100'],
            'db_password' => ['nullable', 'string', 'max:190'],
        ])->validate();
        $data['db_password'] ??= '';

        return $data;
    }

    /** Xato bo'lsa, foydalanuvchi tuzata oladigan matnni qaytaradi. */
    private function probe(array $d): ?string
    {
        try {
            $pdo = new PDO("mysql:host={$d['db_host']};port={$d['db_port']};charset=utf8mb4", $d['db_user'], $d['db_password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 6]);
        } catch (PDOException $e) {
            return match (true) {
                in_array($e->getCode(), [1045, 1698], true) => 'Foydalanuvchi nomi yoki parol noto\'g\'ri.',
                $e->getCode() === 2002 => 'Baza serveri topilmadi. Open Server\'da host sifatida modul nomini yozing, masalan MySQL-8.4. Hostingda odatda localhost.',
                default => 'Bazaga ulanib bo\'lmadi: '.mb_scrub($e->getMessage()),
            };
        }

        $name = '`'.str_replace('`', '``', $d['db_name']).'`';
        try {
            $pdo->exec("USE {$name}");
        } catch (PDOException) {
            try {
                $pdo->exec("CREATE DATABASE {$name} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE {$name}");
            } catch (PDOException) {
                return 'Bunday baza yo\'q va uni yaratishga ruxsat yetmadi. Bazani hosting panelida yarating va foydalanuvchiga ruxsat bering.';
            }
        }

        $version = (string) $pdo->query('select version()')->fetchColumn();
        $maria = stripos($version, 'mariadb') !== false;
        preg_match('/(\d+\.\d+(?:\.\d+)?)(?=-mariadb)|^\d+\.\d+(?:\.\d+)?/i', $version, $m);
        if (version_compare($m[0] ?? '0', $maria ? '10.3' : '5.7.8', '<')) {
            return "Baza versiyasi eski: {$version}. MySQL 5.7.8 yoki MariaDB 10.3 dan yangisi kerak.";
        }

        // Zaxiradan qaytarish bazani to'liq almashtiradi, shuning uchun u faqat CMS niki bo'lishi shart.
        if ($pdo->query('show tables')->fetchColumn() !== false) {
            return 'Bu bazada boshqa saytning jadvallari bor. Ma\'lumot yo\'qolmasligi uchun bo\'sh baza tanlang.';
        }

        return null;
    }

    public function run(Request $request, Health $health)
    {
        if ($health->blocked()) {
            return response()->json(['ok' => false, 'message' => 'Hosting talablarga javob bermaydi.'], 422);
        }
        $db = $this->databaseInput($request);
        $data = Validator::make($request->all(), [
            'site_title' => ['required', 'string', 'max:120'],
            'languages' => ['required', 'array', 'min:1'],
            'languages.*' => ['string', 'in:'.implode(',', array_keys(self::LANGUAGES))],
            'default_language' => ['required', 'string', 'in_array:languages.*'],
            'timezone' => ['required', 'timezone'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'email', 'max:190'],
            'admin_password' => ['required', 'string', 'min:10', 'max:190'],
        ], ['in_array' => 'Asosiy til tanlangan tillar ichida bo\'lsin.', 'timezone' => 'Vaqt mintaqasi noto\'g\'ri.'])->validate();

        if ($error = $this->probe($db)) {
            return response()->json(['ok' => false, 'message' => $error], 422);
        }
        @set_time_limit(300);

        config(['cms.timezone' => $data['timezone'], 'database.default' => 'mysql', 'database.connections.mysql' => [...config('database.connections.mysql'),
            'url' => null, 'host' => $db['db_host'], 'port' => $db['db_port'], 'database' => $db['db_name'], 'username' => $db['db_user'], 'password' => $db['db_password'], 'unix_socket' => '']]);
        DB::purge('mysql');

        $created = false;
        try {
            $created = true;
            Artisan::call('migrate', ['--force' => true]);
            DB::transaction(fn () => $this->seed($data));
            EnvFile::write(base_path('.env'), [
                'APP_NAME' => $data['site_title'],
                'APP_URL' => rtrim($request->getSchemeAndHttpHost().$request->getBaseUrl(), '/'),
                'DB_CONNECTION' => 'mysql', 'DB_HOST' => $db['db_host'], 'DB_PORT' => (string) $db['db_port'],
                'DB_DATABASE' => $db['db_name'], 'DB_USERNAME' => $db['db_user'], 'DB_PASSWORD' => $db['db_password'],
            ]);
            Settings::flush();
            Languages::flush();
            if ($request->boolean('demo')) {
                // Namuna kontent qo'shimcha: u chiqmay qolsa ham o'rnatish bekor qilinmaydi.
                rescue(fn () => DB::transaction(fn () => app(DemoContent::class)->create(User::firstOrFail())));
            }
            Installation::lock();
        } catch (Throwable $e) {
            Log::error('O\'rnatish xatosi: '.$e->getMessage());
            // Baza o'rnatishdan oldin bo'sh ekani tekshirilgan, shuning uchun faqat o'zimiz yaratgan jadvallar olib tashlanadi.
            if ($created) {
                rescue(fn () => Artisan::call('migrate:reset', ['--force' => true]), report: false);
                rescue(fn () => DB::statement('drop table if exists migrations'), report: false);
            }

            return response()->json(['ok' => false, 'message' => 'O\'rnatib bo\'lmadi: '.mb_scrub($e->getMessage())], 500);
        }

        return response()->json(['ok' => true, 'redirect' => $request->getBaseUrl().'/install/done']);
    }

    private function seed(array $data): void
    {
        foreach (array_values(array_unique($data['languages'])) as $i => $code) {
            Language::create(['code' => $code, ...self::LANGUAGES[$code], 'is_default' => $code === $data['default_language'], 'sort' => $i]);
        }
        User::create(['name' => $data['admin_name'], 'email' => $data['admin_email'], 'password' => $data['admin_password'], 'role' => Role::SuperAdmin->value, 'is_active' => true]);
        Menu::create(['name' => 'Yuqori menyu', 'location' => 'header', 'items' => []]);
        Menu::create(['name' => 'Pastki menyu', 'location' => 'footer', 'items' => []]);
        Settings::put([
            'site.title' => array_fill_keys($data['languages'], $data['site_title']),
            'site.timezone' => $data['timezone'], 'site.mode' => 'blade', 'theme.active' => 'default',
            'contact.recipient' => $data['admin_email'],
        ]);
    }

    public function done()
    {
        return response()->view('install.done');
    }
}
