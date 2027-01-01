# Universal CMS

Korporativ saytlar uchun ko'p tilli CMS. Laravel 13 va Filament 5 asosida. Oddiy hostingda ishlaydi: Redis, navbat xizmati, cron va npm kerak emas.

## Nimasi bor

- Sahifa, post, keys-stadi va vakansiyalar, 13 xil kontent bloki, nashr vaqtini oldindan belgilash, oldingi versiyalar
- Har til uchun alohida matn, manzil (slug), SEO va nashr holati
- SEO: title shablonlari, canonical, hreflang, sitemap, robots.txt, JSON-LD, manzil o'zgarsa avtomatik 301, sahifa tekshiruvi
- Media kutubxonasi: WebP nusxalar, har tilda alt matn
- Beshta rol: super administrator, administrator, muharrir, muallif, SEO mutaxassisi
- ZIP orqali o'rnatiladigan temalar va tema sozlamalari
- Blade sayt yoki faqat o'qish uchun API (Next.js, React)
- Brauzerdagi o'rnatgich, bosqichli zaxira nusxa, hosting tekshiruvi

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

`/api/v1/site`, `/entries`, `/entries/{type}/{slug}`, `/resolve?path=`, `/redirects`. Kalit admin paneldagi "API kalitlari" bo'limida beriladi va `Authorization: Bearer ...` sarlavhasida yuboriladi. Faqat nashr qilingan kontent chiqadi.
