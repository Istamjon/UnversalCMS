# Loyihada ishlash tartibi

## Muhit

```
git clone https://github.com/Istamjon/UnversalCMS.git
cd UnversalCMS
composer install
```

Keyin saytni brauzerda oching va o'rnatgichdan o'ting (Open Server sozlamasi [README](README.md) da).

## Tarmoqlar

- `main` har doim ishlaydigan holatda turadi, unga faqat pull request orqali qo'shiladi.
- Har ish uchun alohida tarmoq oching: `feature/...`, `fix/...`, `docs/...`.
- PR birlashtirilganda bitta commit bo'lib tushadi (squash). PR sarlavhasi o'sha commit nomi bo'ladi, shuning uchun uni aniq yozing.

## Tekshiruvlar

```
composer format   # kod uslubini to'g'rilaydi
composer lint     # kod uslubini tekshiradi
composer test     # testlar
```

GitHub har PR'da shularni PHP 8.3, 8.4, 8.5, MySQL 8.4 va MariaDB 10.11 da bajaradi va o'rnatish paketi yig'ilishini tekshiradi.

Kontent qoidalari `app/Cms` ichida turadi, panel va API ularni chaqiradi. Yangi qoidani panel formasiga emas, o'sha yerga yozing va test qo'shing.

## Versiya chiqarish

Versiya raqami [SemVer](https://semver.org/lang/ru/) bo'yicha: tuzatish `0.1.1`, yangi imkoniyat `0.2.0`.

1. `config/cms.php` dagi `version` ni oshiring va `CHANGELOG.md` ga bo'lim qo'shing, PR orqali `main` ga qo'shing.
2. Teg qo'ying: `git tag v0.1.1 && git push origin v0.1.1`.
3. GitHub paketni yig'adi, imzolaydi va [Releases](https://github.com/Istamjon/UnversalCMS/releases) sahifasiga chiqaradi.

Buning uchun bir marta `release` muhitiga `CMS_SIGNING_KEY` maxfiy qiymati qo'shilgan bo'lishi kerak.
