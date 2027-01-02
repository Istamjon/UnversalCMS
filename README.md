# Universal CMS

[![CI](https://github.com/Istamjon/UnversalCMS/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Istamjon/UnversalCMS/actions/workflows/ci.yml)

Korporativ saytlar uchun ko'p tilli CMS. Laravel 13 va Filament 5 asosida. Oddiy hostingda ishlaydi: Redis, navbat xizmati, cron va npm kerak emas.

## Nimasi bor

- Sahifa va postlar, 13 xil kontent bloki, nashr vaqtini oldindan belgilash, oldingi versiyalar
- Har til uchun alohida matn, manzil (slug), SEO va nashr holati
- SEO: title shablonlari, canonical, hreflang, sitemap, robots.txt, JSON-LD, manzil o'zgarsa avtomatik 301, sahifa tekshiruvi
- Media kutubxonasi: WebP nusxalar, har tilda alt matn
- Beshta rol: super administrator, administrator, muharrir, muallif, SEO mutaxassisi
- ZIP orqali o'rnatiladigan temalar va tema sozlamalari
- Blade sayt yoki faqat o'qish uchun API (Next.js, React)
- Kerakli saytda yoqiladigan "Keys-stadi" va "Vakansiya" bo'limlari, har turga o'z maydonlari
- Sayt ichida qidiruv, ikki bosqichli kirish, formalarda fayl va captcha
- Google Analytics, Yandex Metrika va Tag Manager ID orqali, cookie roziligi
- Brauzerdagi o'rnatgich, qo'lda yoki jadval bo'yicha zaxira nusxa, hosting tekshiruvi
- Admin paneldan imzolangan ZIP bilan yangilash; xato chiqsa, fayllar va baza eski holatga o'zi qaytadi

## Talablar

PHP 8.3 yoki yangiroq (pdo_mysql, gd, mbstring, intl, zip, fileinfo, sodium), MySQL 5.7.8+ yoki MariaDB 10.3+.

## Open Server Panel 6.5 da o'rnatish

1. Loyihani `home` ichidagi alohida papkaga oling va kutubxonalarni o'rnating (Open Server konsolida):

   ```
   git clone -b cms-v1 https://github.com/Istamjon/UnversalCMS.git cms.local
   cd cms.local
   composer install --no-dev
   ```

2. Loyiha papkasida `.osp\project.ini` yarating. PHP modul nomini o'zingizda o'rnatilganiga moslang:

   ```ini
   [cms.local]
   php_engine = PHP-8.4
   web_root   = {base_dir}\public
   ```

3. PHP va MySQL modullarini yoqing, Open Server'ni qayta ishga tushiring va `http://cms.local` ni oching.
4. O'rnatgichda baza hosti modul nomi bo'ladi (masalan `MySQL-8.4`), foydalanuvchi `root`, parol odatda bo'sh. Baza yo'q bo'lsa, o'zi yaratiladi.

Admin panel: `/admin`.

## Oddiy hostingda o'rnatish

Domen papkasini loyihadagi `public` papkasiga yo'naltiring va saytni brauzerda oching. Papkani o'zgartirib bo'lmasa, Apache'da ildizdagi `.htaccess` so'rovlarni `public` ichiga o'tkazadi; o'rnatgich maxfiy fayllar ochiq qolgan-qolmaganini o'zi tekshiradi.

## Tema yaratish

Tema `themes/<nom>` papkasida turadi: `theme.json` (nom, versiya, sozlamalar), `views/` (Blade) va `assets/`. Yo'q shablon `themes/default` dan olinadi, shuning uchun faqat o'zgaradigan fayllarni yozish kifoya.
Tema PHP kod ishga tushira oladi, faqat ishonchli manbadan o'rnating.

## API

`/api/v1/site`, `/entries`, `/entries/{type}/{slug}`, `/search?q=`, `/resolve?path=`, `/redirects`. `/site` ichidagi `tracking` hisoblagich IDlari va cookie roziligi matnini beradi. Kalit admin paneldagi "API kalitlari" bo'limida beriladi va `Authorization: Bearer ...` sarlavhasida yuboriladi. Faqat nashr qilingan kontent chiqadi.

Next.js yoki React uchun:

- **Formalar.** `GET /api/v1/forms/{kod}?locale=uz` bosqichlar, maydonlar va uslubni beradi. Javob `POST /api/v1/forms/{kod}` ga `{"locale":"uz","page":"https://...","values":{"name":"Ali"}}` ko'rinishida yuboriladi. `"step":0` qo'shilsa, faqat shu bosqich tekshiriladi, hech narsa saqlanmaydi. Xato bo'lsa 422 va `errors` qaytadi. So'rovni tashqi sayt serveri yuborsin, kalit brauzerga chiqmasin. Fayl maydoni bor forma JSON emas, `multipart/form-data` bilan yuboriladi: `values[resume]`. Captcha API orqali kelgan javobdan so'ralmaydi. Robotlardan himoya uchun formaga yashirin `website` maydonini qo'shing va `values` ichida yuboring, so'rovlar sonini ham o'zingiz cheklang.
- **Formaning CSS kodi.** API javobidagi `style.css` formaning o'z kodi, hamma selektori `#form-{kod}` ichiga bog'langan. U ishlashi uchun forma elementiga `id="form-{kod}"` bering va `style.variables` ni `style` atributiga emas, shu koddan oldingi CSS qoidasiga yozing.
- **Telegram.** API orqali kelgan ariza ham Telegramga boradi. Xabar javobdan keyin yuboriladi, yetmasa 1 daqiqadan 1 kungacha oraliq bilan 7 marta qayta uriniladi. Cron kerak emas: navbatni saytga yoki panelga kelgan so'rovlar yurgizadi, PHP-FPM va LiteSpeed'dan boshqa serverda esa faqat panel va yangi arizalar.
- **Qoralamani ko'rish.** Sozlamalarda headless rejim yoqilsa, paneldagi "Ko'rib chiqish" tugmasi tashqi saytni `/api/preview?token=...` manzilida ochadi. Tashqi server `GET /api/v1/preview?token=...` so'rovini API kaliti bilan yuboradi. Token 2 soat ishlaydi.
- **Webhook.** Kontent o'zgarsa, ko'rsatilgan manzilga `{"event":"content.changed","at":"...","paths":["/narxlar"]}` yuboriladi. `X-Cms-Signature: sha256=...` bu so'rov matnining HMAC-SHA256 imzosi. `paths` bo'sh bo'lsa, umumiy narsa o'zgargan (sozlama, menyu), hamma sahifani yangilang. Rejadagi nashr vaqti kelganda webhook shu vaqtdan keyingi birinchi so'rovda ketadi (cron ishlatilmaydi), shuning uchun tashqi saytda vaqtli yangilash (revalidate) ham qo'ying.

O'z temangizda formani `{{ $site->form($b['form_id'] ?? null, $seo['url'] ?? '') }}` chiqaradi. Ranglarini temadagi `--text`, `--bg`, `--muted`, `--primary`, `--on-primary`, `--radius` o'zgaruvchilaridan oladi.

## Yangilash

Admin panelda "Tizim / Yangilash" bo'limiga yangi versiya ZIP faylini yuklang. Jarayon to'xtab qolsa, sahifani yangilang: u to'xtagan joyidan davom etadi. Sahifa yopilib ketgan bo'lsa, `/update.php#KALIT` manzilini oching, kalit `storage/app/private/updates/state.json` ichidagi `token` qiymati.

## Ishlab chiquvchi uchun

```
composer install
vendor/bin/phpunit
```

Ish tartibi va versiya chiqarish [CONTRIBUTING.md](CONTRIBUTING.md) da, o'zgarishlar [CHANGELOG.md](CHANGELOG.md) da, zaiflik haqida xabar berish [SECURITY.md](SECURITY.md) da.

Paketni qo'lda yig'ish: toza nusxada `composer install --no-dev` qiling, keyin `php artisan cms:release <maxfiy kalit fayli>`. Maxfiy kalit repoga qo'yilmaydi. U yo'qolsa, o'rnatilgan saytlar yangi paketlarni qabul qilmaydi.
