<?php

use App\Cms\Panel\Failures;
use App\Cms\System\BackupSchedule;
use App\Cms\System\ReleaseBuilder;
use App\Cms\System\Signer;
use App\Cms\Theme\ThemeManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

// Bu buyruqlar ishlab chiquvchi uchun. Sayt egasiga terminal kerak emas.

Artisan::command('cms:keys {private : Maxfiy kalit yoziladigan fayl}', function (string $private) {
    if (file_exists($private) || file_exists(base_path('cms-public.key'))) {
        return $this->fail('Kalit allaqachon bor. Almashtirilsa, eski saytlar yangi paketlarni qabul qilmaydi.');
    }
    $pair = sodium_crypto_sign_keypair();
    touch($private);
    chmod($private, 0600);
    file_put_contents($private, base64_encode(sodium_crypto_sign_secretkey($pair))."\n");
    file_put_contents(base_path('cms-public.key'), base64_encode(sodium_crypto_sign_publickey($pair))."\n");
    $this->info("Maxfiy kalit: {$private}. Uni repoga qo'shmang va nusxasini saqlang.");
})->purpose('Imzo kalitlarini yaratadi');

Artisan::command('cms:release {private : Maxfiy kalit fayli} {out? : Natija ZIP fayli}', function (ReleaseBuilder $builder, string $private, ?string $out = null) {
    $out ??= base_path('build/cms-'.config('cms.version').'.zip');
    $count = $builder->build($out, (string) file_get_contents($private));
    $this->info("{$out}: {$count} fayl, ".round(filesize($out) / 1048576, 1).' MB');
})->purpose('O\'rnatish va yangilash uchun imzolangan ZIP yig\'adi (toza nusxada, composer install --no-dev dan keyin)');

Artisan::command('cms:backup', function () {
    if (! BackupSchedule::every()) {
        return $this->fail('Jadval o\'chiq. Uni panelda, Zaxira nusxalar sahifasida yoqing.');
    }
    while (! BackupSchedule::run()) {
        usleep(200000); // boshqa jarayon shu nusxani davom ettirayotgan bo'lishi mumkin
    }
    $failed = Failures::last(Failures::BACKUP);

    return $failed ? $this->fail($failed['message']) : $this->info('Tayyor.');
})->purpose('Vaqti kelgan bo\'lsa, avtomatik zaxirani oxirigacha oladi. Cron bor hostingda soatiga bir marta qo\'yish mumkin');

Artisan::command('cms:verify {zip : Yig\'ilgan paket}', function (string $zip) {
    $archive = new ZipArchive;
    if ($archive->open($zip) !== true
        || ! app(Signer::class)->verify((string) $archive->getFromName('cms-release.json'), trim((string) $archive->getFromName('cms-release.sig')))) {
        return $this->fail('Imzo cms-public.key ga mos emas. Saytlar bu paketni qabul qilmaydi.');
    }
    $this->info('Imzo to\'g\'ri.');
})->purpose('Paket imzosini cms-public.key bilan tekshiradi');

Artisan::command('cms:sign-theme {theme : Tema papkasi nomi} {private : Maxfiy kalit fayli}', function (string $theme, string $private) {
    $root = app(ThemeManager::class)->root($theme);
    $hashes = [];
    foreach (File::allFiles($root) as $file) {
        $name = str_replace('\\', '/', $file->getRelativePathname());
        if ($name !== 'theme.sig') {
            $hashes[$name] = hash_file('sha256', $file->getPathname());
        }
    }
    file_put_contents($root.'/theme.sig', app(Signer::class)->sign(Signer::canonical($hashes), (string) file_get_contents($private))."\n");
    $this->info(count($hashes).' fayl imzolandi.');
})->purpose('Temani imzolaydi');
