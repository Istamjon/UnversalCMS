# O'zgarishlar tarixi

Tartib [Keep a Changelog](https://keepachangelog.com/ru/1.1.0/) bo'yicha, versiyalar [SemVer](https://semver.org/lang/ru/) bo'yicha.

## [Unreleased]

### O'zgardi

- Admin panel ko'rinishi yangilandi: yon menyu, ranglar, yorug' va qorong'i mavzu, telefon ko'rinishi
- Panel ranglari: to'q ko'k yon menyu, ko'k tugmalar, och fon, shunga mos qorong'i mavzu
- Asosiy panel: tepada kutayotgan ishlar soni (arizalar, tekshiruv, tarjima; muallifda o'z qoralamalari), to'liq ro'yxatga havolalar, sayt holati (zaxira nusxa, pochta, hosting), yangi sayt uchun boshlash ro'yxati. Har kim faqat o'zi ocha oladigan yozuv va tilni ko'radi, rejadagi matn "saytda" deb sanalmaydi
- Ro'yxatlar: holat bo'limlari sonlari bilan, sarlavha yonida rasm va manzil
- Tillar nom yoki kod o'rniga SVG bayroq bilan ko'rsatiladi: admin panelda va saytning til almashtirgichida
- Yozuv muharriri: sarlavha, til, ko'rib chiqish va saqlash bitta yopishqoq qatorda, qolgani Kontent, Meta va SEO bo'limlarida, holat va umumiy maydonlar o'ng ustunda
- Matnlar: yorliq, izoh, tugma va xabarlar qisqartirildi, freymvorkning inglizcha qolgan yozuvlari tarjima qilindi
- Telefonda jadvallar ustma-ust ko'rinadi, sozlamalarda "Saqlash" tugmasi doim ko'rinib turadi
- O'rnatgich va yangilash sahifasi panel ranglarida, xato aynan o'z maydoni ostida chiqadi
- Yon menyu: Kontent va Boshqaruv guruhlari, pastda ochiladigan Sozlamalar va Tizim, ichki bandlar chiziq bilan ajratilgan, ochiq sahifaning bo'limi o'zi ochiladi
- Standart tema 1.3.0: ro'yxatlarda yo'l ko'rsatkichi, menyuda joriy sahifa, aloqa formasida majburiy maydon belgisi
- Kontent katta ekranda to'liq kenglikda, holat bo'limlaridagi ortiqcha scrollbar olib tashlandi
- Profil: kartalarga ajratildi, rol va tillar ko'rinadi, parol hamma joyda kamida 10 belgi
- Media: kartalar ixcham, fayl turi belgisi, yuklash oynasi o'zbekcha
- SMTP xatosi nima qilish kerakligini o'zbekcha aytadi, port tekshiriladi, "O'chiq" tanlovi `.env` dagi pochtani ham o'chiradi
- Vizual muharrir: katta sarlavha va belgilar soni, to'liq asboblar paneli (H2-H6, rang, tekislash, chiziq, video), so'zlar soni, 30 soniyada zaxira nusxa, saqlamasdan ko'rib chiqish
- SEO paneli: 100 balli baho va kamchiliklar ro'yxati, meta description va kalit so'zlarni matndan avtomatik to'ldirish
- Nashr paneli: slug, qisqa tavsif va asosiy rasmni matndan olish, kategoriyani joyida qo'shish
- Xarita bloki: Google, Yandex va OpenStreetMap
- Media: katak va ro'yxat ko'rinishi, tanlov eslab qolinadi
- Sozlamalar: rasmlarni siqish, sifati, nusxa o'lchamlari, saqlash joyi, eski rasmlarni qayta ishlash, rasm, video va xaritalarni kechiktirib yuklash
- Matn ichidagi rasmlar ham kichik nusxalardan foydalanadi. Standart tema 1.4.0
- Parolni tiklash xati o'zbekcha, ariza xatida bo'sh satrlar chiqmaydi
- Bayroqlar: ro'yxatlarda rangli nuqtasiz (nashr qilinmagani xira), har til maydonida o'z qatorida, "Holat" yonida yo'q
- Brauzer saqlangan login yoki emailni panel maydonlariga o'zi yozmaydi
- Menyu havolasi tekshiriladi: `sayt.uz` ga `https://` qo'shiladi, noto'g'ri manzil saqlanmaydi
- Saytda ota band ko'rinmasa, ichki bandlari yo'qolmaydi. Tarjimasiz havola asosiy tildagi matni bilan chiqadi
- Standart tema 1.6.0: yuqori va pastki menyuda uch daraja, pastki menyuda yangi oynada ochish, ichki menyu ekrandan chiqib ketmaydi, Escape yopadi
- Bir xil tizim: bo'limlar, saqlash qatori va orqaga qaytish strelkasi sozlamalar, rol, menyu va forma ekranlarida bir xil. Kategoriya va tillarda tartiblash tugmasi yozuvli, rol va zaxira amallarida belgi bor
- Telefon: ro'yxat qatori ixcham (nomi chapda, qiymati o'ngda), sarlavha va tugma bir qatorda, blok tanlash oynasi ekranga sig'adi, ochiq bo'lim ko'rinib turadi, bosish maydoni kattalashdi
- Xato sahifalari (403, 404, 419, 429, 500, 503) uch tilda, ikki mavzuda va qaytish tugmasi bilan
- Standart tema 1.8.0: sahifalash tugmalari, pastki chiziq ustunga teng, tema kartasida rasm
- Yozuv muharriri: matn va bloklar bitta muharrirda. Blok matn ichiga qo'yiladi, suriladi, nusxalanadi, tahrirlanadi va o'chiriladi, atrofidagi matn yozishga ochiq qoladi. Bazadagi va API'dagi ko'rinish o'zgarmagan
- Matn va fon uchun istalgan rang: rang tanlagich, kod yoki inglizcha nom, yomon o'qilsa ogohlantirish. Standart tema 1.9.0 shu ranglarni ko'rsatadi

### Qo'shildi

- Sayt ichida qidiruv: `/search`, har tilda o'z natijasi, topilgan so'z belgilanadi. Apostrof va qo'shimchalar farq qilmaydi. API: `GET /api/v1/search?q=`. Sozlamalarda o'chiriladi
- Keys-stadilar va Vakansiyalar bo'limlari: odatda o'chiq, Sozlamalar, Kontent turlari sahifasida yoqiladi. Vakansiyada maosh, muddat, masofadan ishlash va ariza formasi bor, muddati o'tgani ro'yxatdan chiqadi, Google uchun JobPosting qo'yiladi
- Qo'shimcha maydonlar: har kontent turiga o'z maydonlari (matn, raqam, sana, havola, tanlov, rasm), tilga bo'lib yoki umumiy. Saytda va API'da (`fields`) chiqadi
- "Ko'rinish" bo'limi: temalar, menyular, vidjetlar, tema sozlamalari, CSS kodi, HTML kodi va robots.txt bir joyda. Eski manzillar va saqlangan sozlamalar o'zgarmagan, robots.txt Umumiy sozlamalardan shu yerga ko'chdi
- Vidjetlar: matn, havolalar, oxirgi postlar, kategoriyalar, aloqa ma'lumotlari va rasm, har tilda. Joylarni tema `theme.json` dagi `widgets` bilan belgilaydi, API `/site` javobida ham bor. Standart tema 1.10.0: sayt oxiri hamda post va ro'yxatlar yonidagi ustun
- CSS kodi butun saytga qo'shiladi, yopilmagan qavs yoki izoh qator raqami bilan aytiladi. HTML kodi `<head>`, sahifa boshi va oxiriga qo'yiladi, uni faqat tizim ruxsati borlar o'zgartiradi, ko'rib chiqishda ishlamaydi
- "Lokalizatsiya" bo'limi: tilni JSON faylga yuklab olish va fayldan qo'shish yoki yangilash, saytning tayyor yozuvlarini har tilda o'zgartirish. O'zgartirilgani bazada turadi va CMS yangilansa ham saqlanadi
- Formalar: har formaning o'z CSS kodi. Muharrir rangli, ko'rinishi shu zahoti yangilanadi, xato qator raqami bilan aytiladi. Kod faqat shu formaga ta'sir qiladi va tayyor uslubdan ustun turadi, yomon o'qiladigan rang to'g'rilanmaydi, faqat ogohlantiriladi
- Formalar: arizalar Telegram botga boradi. Sozlamalarda umumiy bot, har formada o'z boti, chatlari, xabar matni va o'chirish. Sinov tugmasi, chatlarni topish, yetmagan xabarni cron'siz qayta yuborish, arizada yetkazish holati
- Forma quruvchi bitta ekranda: chapda maydonlar, o'rtada saytdagidek jonli forma, o'ngda bosilgan elementning mazmuni va ko'rinishi. Maydon jonli formaga suriladi, matn ikki marta bosib joyida yoziladi
- Har elementning o'z uslubi: rang, shrift, chegara, burchak, soya, oraliq va CSS kodi. Faqat shu maydonga yoki hammasiga, sichqoncha ustida, tanlanganda, telefonda va qorong'i mavzuda alohida. Formaning umumiy CSS kodi hammasidan ustun turadi
- Forma quruvchi: qaytarish va takrorlash (Ctrl+Z, Ctrl+Y), saqlash paytida yozilgan matn yo'qolmaydi
- Migratsiya: `form_submissions` jadvaliga `telegram` va `telegram_next_at` ustunlari qo'shiladi, eski yozuvlar o'zgarmaydi
- Formalar bo'limi: 12 turdagi maydon, surib yoki klaviatura bilan joylash, 1-4 ustun, 10 tagacha bosqich, hamma matn har tilda. Tayyor shablonlar: aloqa, qo'ng'iroq so'rash, uch bosqichli loyiha so'rovi
- Forma uslubi: 6 ta tayyor uslub, rang, maydon turi, o'lcham, burchak, tugma va bosqichlar ko'rinishi, yonida jonli ko'rinish. O'qilmaydigan rang o'zi to'g'rilanadi
- Har forma uchun alohida email, rahmat xabari yoki ochiladigan sahifa. Arizalarda forma bo'yicha filtr, hamma javob oynada va CSV'da
- "Aloqa formasi" blokida forma tanlanadi. Eski bloklar asosiy formani ko'rsatadi. Standart tema 1.7.0
- Yangi "Formalar" ruxsati: administrator va muharrirda bor, o'zgartirilgan rollarga qo'lda beriladi
- API: `/forms`, `/forms/{kod}` formani beradi va javobni qabul qiladi
- Menyu quruvchi to'liq sahifada: sahifa, post, kategoriya va havolalarni bir yo'la qo'shish, surib yoki klaviatura bilan tartiblash va ichkariga kiritish, uch darajagacha
- Menyuda o'chirilgan, nashr qilinmagan va tarjimasiz bandlar ko'rinadi. Sahifa yoki kategoriyani o'chirishda uning menyuda turgani aytiladi
- Menyu o'zgarishlari jurnalga yoziladi
- Header: panel tili, yorug' va qorong'i mavzu, bildirishnomalar va profil bir qatorda
- Jadval bo'yicha zaxira: har kuni, hafta yoki oy, nechta nusxa saqlanishi tanlanadi. Cron shart emas, bor bo'lsa `php artisan cms:backup`. Olinmasa, panelda ogohlantiradi. Fayllar bilan olingan nusxaga arizalardagi fayllar ham kiradi
- Formada fayl maydoni: turi, hajmi va soni tanlanadi, fayl ochiq papkada turmaydi, uni faqat arizalarni ko'ra oladigan xodim yuklab oladi, emailga ham biriktiriladi. "Ishga ariza, rezyume bilan" shabloni
- Formalar uchun captcha: Cloudflare Turnstile, Google reCAPTCHA v2 yoki hCaptcha. Xizmat ishlamay qolsa, arizalar yo'qolmaydi
- Hisoblagichlar kod yozmasdan: Google Analytics 4, Yandex Metrika va Google Tag Manager, faqat ID qo'yiladi
- Cookie roziligi: tashrifchi ruxsat bermaguncha hisoblagich yuklanmaydi, statistika va reklama alohida tanlanadi, javobni sayt pastidagi havoladan o'zgartiradi. Har qanday temada ishlaydi, API'da `/site` ichidagi `tracking`. Standart tema 1.12.0
- Ikki bosqichli kirish: telefondagi ilova kodi va zaxira kodlar, profilda yoqiladi. Sozlamalar, Xavfsizlik sahifasida hamma uchun majburiy qilinadi, telefoni yo'qolgan xodimnikini administrator bekor qiladi
- Panel o'zbek, rus va ingliz tilida, tanlov har foydalanuvchi uchun eslab qolinadi
- Bildirishnomalar: yangi arizalar, tekshiruv kutayotgan matnlar, yuborilmagan xat va webhook, hosting muammolari. Har kim o'z ruxsatiga mosini ko'radi
- Rollar sahifasi: rol yaratish, nusxalash va tahrirlash, ruxsatlar sahifa va postlar uchun alohida, tillar bo'yicha cheklov. O'zida yo'q ruxsatni hech kim bera olmaydi, oxirgi bosh administratorni olib tashlab bo'lmaydi
- Media kutubxonasi oynasi: rasm tanlanadigan hamma joyda ko'rish, qidirish, filtr, yuklash va tanlash
- Media va arizalarni bir yo'la o'chirish, arizani telefon va email bo'yicha qidirish, foydalanuvchilarda rol filtri
- Faylni o'chirishda ogohlantirish galereya, matn ichidagi rasm, SEO rasmi va sozlamalarni ham hisobga oladi

- Bo'sh qator yonidagi "+" tugmasi: matn orasiga istalgan blokni qo'yadi
- Matn muharririda HTML ko'rinishi, to'liq ekran va media kutubxonasidan rasm qo'yish
- Yozuvlar bo'yicha umumiy qidiruv (Ctrl+K)
- API kalitini nusxalash tugmasi, arizada telefon va email havolalari
- Sahifalar va postlar ro'yxatida "Faqat meniki" filtri

### Olib tashlandi

- Keys-stadilar va Vakansiyalar endi odatda yo'q. Kerakli saytda Sozlamalar, Kontent turlari sahifasida yoqiladi

### Xavfsizlik

- Domen CMS papkasiga qaratilgan hostingda `/vendor/fayl.php/public/` ko'rinishidagi manzil `public` dan tashqaridagi PHP faylni ishga tushirardi
- Bitta tilga cheklangan xodim yozuvni hamma tildagi matni bilan o'chira olmaydi
- O'rnatgich faqat bo'sh bazani qabul qiladi: zaxiradan qaytarish boshqa dasturning jadvallarini o'chirib yuborishi mumkin edi
- Amallar jurnaliga API kalit, til, redirect, tiklash, butunlay o'chirish va bazani qaytarish ham yoziladi

### Tuzatildi

- Panelda til, redirect yoki kategoriya o'chirilgach, kesh ham tozalanadi: ilgari o'chirilgani ro'yxatda va saytda ko'rinib turishi mumkin edi
- Oxirida `/` bor manzil `/public/...` ga burilib, dublikat sahifa ochilardi. Endi toza manzilga o'tadi
- Ota sahifa boshqa tilga tarjima qilinsa yoki butunlay o'chirilsa, ichki sahifalarning eski havolalari 404 bo'lmaydi, yangi manzilga buriladi
- Bosh sahifa qilib tanlangan sahifaning eski manzili `/` ga buriladi
- Rejadagi nashr vaqti kelganda webhook yuboriladi, sahifalar keshi to'liq tezlikka qaytadi, manzildagi eski redirect sahifani to'sib qo'ymaydi
- Ikki kundan ortiq ochiq turgan sahifadan yuborilgan ariza yo'qolardi, lekin "qabul qilindi" deyilardi. Endi 30 kungacha qabul qilinadi, undan keyin xato chiqadi
- Eskirgan kesh fayllari har soatda tozalanadi, `?page=...` keshni ko'paytirmaydi
- Yangilash fayllar tayyorlanayotganda tashlab ketilsa, sayt 15 daqiqadan keyin o'zi ochiladi
- Redirect halqasi asosiy til prefiksi va to'liq manzil orqali ham topiladi
- Yangi til kodi bor sahifa manzilini to'sib qo'ymaydi, ikki tilga bitta hreflang yozilmaydi
- Sitemap: canonical o'ziga qaragan sahifa tushib qolmaydi. Savol-javob bloki uchun FAQPage sxemasi
- Blogda hali chiqmagan matnli kategoriya ko'rinmaydi
- API: `resolve` asosiy til prefiksi va bosh sahifa slug'ini redirect qilib beradi
- Zaxira: `uploads` papkasi bo'lmasa ham olinadi, katta matnli baza qismlab qaytariladi
- Band slug xabari yozuv savatda ekanini aytadi, buzuq `theme.json` tushunarli xabar beradi
- Yangi yozuvda "Blok qo'shish" ro'yxati sarlavha qatori ostida qolib ketishi
- Kontrast, kichik tugmalar, nomsiz havolalar va klaviatura bilan ishlash
- Majburiy maydon xabari brauzer tilida chiqishi

## [0.1.0]

Birinchi versiya.

- Sahifa, post, keys-stadi va vakansiyalar, 13 xil kontent bloki, rejalashtirilgan nashr, oldingi versiyalar
- Har til uchun alohida matn, manzil, SEO va nashr holati
- Hreflang, sitemap, canonical, JSON-LD, avtomatik 301, SEO tekshiruvi
- Media kutubxonasi, menyular, aloqa formasi, beshta rol
- ZIP orqali o'rnatiladigan temalar
- Brauzerdagi o'rnatgich, zaxira va qaytarish, imzolangan yangilash
- Faqat o'qish uchun API, qoralamani ko'rish tokeni, webhook
