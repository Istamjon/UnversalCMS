@extends('install.layout')
@section('body')
<h1>CMS o'rnatish</h1><p class="m">Uch qadam, terminal kerak emas.</p>
<ol class="steps"><li class="on">Hosting</li><li>Baza</li><li>Sayt</li></ol>
<form id="f" novalidate>
@csrf
<section class="card" data-step="0">
    <h2>Hosting tekshiruvi</h2>
    <table>@foreach ($checks as $c)<tr><td>{{ $c['label'] }}@if ($c['state'] !== 'ok')<small>{{ $c['help'] }}</small>@endif</td><td class="{{ $c['state'] }}">{{ $c['value'] }}</td></tr>@endforeach
    <tr><td>Maxfiy fayllar yopiqligi<small id="probe-help" hidden></small></td><td id="probe" class="warn">Tekshirilmoqda...</td></tr></table>
    <noscript><p class="msg bad">O'rnatish uchun brauzerda JavaScript yoqilgan bo'lishi kerak.</p></noscript>
    <button type="button" id="to-db" disabled>Davom etish</button>
</section>
<section class="card" data-step="1" hidden>
    <h2>Ma'lumotlar bazasi</h2><p class="m">MySQL yoki MariaDB. Hosting panelida yaratgan bazangiz ma'lumotlarini yozing.</p>
    <div class="two"><label>Host<input name="db_host" value="localhost" autocomplete="off"><small>Open Server'da modul nomi, masalan MySQL-8.4</small></label><label>Port<input name="db_port" value="3306" inputmode="numeric"></label></div>
    <label>Baza nomi<input name="db_name" autocomplete="off"></label>
    <label>Foydalanuvchi<input name="db_user" autocomplete="off"></label>
    <label>Parol<input name="db_password" type="password" autocomplete="off"><small>Open Server'da odatda bo'sh</small></label>
    <button type="button" class="ghost" data-back>Orqaga</button><button type="button" id="check-db">Ulanishni tekshirish</button>
</section>
<section class="card" data-step="2" hidden>
    <h2>Sayt va administrator</h2>
    <label>Sayt nomi<input name="site_title" maxlength="120"></label>
    <fieldset><legend>Sayt tillari</legend><div class="langs">@foreach ($languages as $code => $l)<label><input type="checkbox" name="languages[]" value="{{ $code }}" @checked(in_array($code, ['uz', 'ru', 'en']))> {{ $l['name'] }}</label>@endforeach</div></fieldset>
    <label>Asosiy til<select name="default_language">@foreach ($languages as $code => $l)<option value="{{ $code }}">{{ $l['name'] }}</option>@endforeach</select><small>Manzilida til belgisi bo'lmaydi. Tillarni keyin ham qo'shish mumkin.</small></label>
    <label>Vaqt mintaqasi<select name="timezone">@foreach ($timezones as $z)<option @selected($z === 'Asia/Tashkent')>{{ $z }}</option>@endforeach</select></label>
    <label>Ismingiz<input name="admin_name" autocomplete="name"></label>
    <label>Email<input name="admin_email" type="email" autocomplete="username"></label>
    <label>Parol<input name="admin_password" type="password" autocomplete="new-password" minlength="10"><small>Kamida 10 ta belgi</small></label>
    <div class="langs"><label><input type="checkbox" name="demo" value="1" checked> Namuna sahifalar bilan boshlash</label></div>
    <button type="button" class="ghost" data-back>Orqaga</button><button type="submit" id="run">O'rnatish</button>
</section>
<p class="msg" id="msg" role="status"></p>
</form>
<script>
(() => {
    const base = @json($base), blocked = @json($blocked), form = document.getElementById('f'), msg = document.getElementById('msg');
    const show = (i) => { document.querySelectorAll('[data-step]').forEach((s) => s.hidden = +s.dataset.step !== i); document.querySelectorAll('.steps li').forEach((l, n) => l.classList.toggle('on', n <= i)); say(''); };
    const say = (text, cls = '') => { msg.textContent = text; msg.className = 'msg ' + cls; };
    const send = async (url) => {
        const r = await fetch(base + url, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
        const d = await r.json().catch(() => ({ message: 'Server kutilmagan javob berdi (' + r.status + '). storage/logs papkasini tekshiring.' }));
        if (!r.ok || !d.ok) throw new Error(d.errors ? Object.values(d.errors).flat().join(' ') : d.message);
        return d;
    };
    // .env tashqaridan ochilsa, parollar internetga chiqadi: bunday holatda o'rnatish to'xtaydi.
    (async () => {
        const cell = document.getElementById('probe'), help = document.getElementById('probe-help');
        let open = false, failed = false;
        for (const url of new Set([base + '/.env', base + '/../.env', base + '/../.env.example', '/.env', '/.env.example', '/composer.json', base + '/../composer.json'])) {
            try {
                const r = await fetch(url, { cache: 'no-store', redirect: 'manual' });
                if (r.status === 200 && /APP_KEY=|"laravel\/framework"/.test(await r.text())) open = true;
            } catch { failed = true; }
        }
        cell.textContent = open ? 'Ochiq qolgan' : failed ? 'Tekshirib bo\'lmadi' : 'Yopiq';
        cell.className = open || failed ? 'bad' : 'ok';
        if (open) { help.hidden = false; help.textContent = 'Domen papkasini CMS ichidagi "public" papkasiga yo\'naltiring (Open Server: web_root = {base_dir}\\public) yoki Apache\'da .htaccess ishlashini yoqing. Keyin sahifani yangilang.'; }
        if (failed) { help.hidden = false; help.textContent = 'Sahifani yangilab, qayta urinib ko\'ring.'; }
        document.getElementById('to-db').disabled = open || failed || blocked;
    })();
    document.getElementById('to-db').onclick = () => show(1);
    document.querySelectorAll('[data-back]').forEach((b) => b.onclick = () => show(+b.closest('[data-step]').dataset.step - 1));
    document.getElementById('check-db').onclick = async (e) => {
        e.target.disabled = true; say('Tekshirilmoqda...');
        try { await send('/install/database'); show(2); } catch (x) { say(x.message, 'bad'); }
        e.target.disabled = false;
    };
    form.onsubmit = async (e) => {
        e.preventDefault(); const b = document.getElementById('run');
        if (document.querySelector('[data-step="2"]').hidden) return;
        b.disabled = true; say('O\'rnatilmoqda, sahifani yopmang...');
        try { location.href = (await send('/install/run')).redirect; } catch (x) { say(x.message, 'bad'); b.disabled = false; }
    };
})();
</script>
@endsection
