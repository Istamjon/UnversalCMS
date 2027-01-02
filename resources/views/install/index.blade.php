@extends('install.layout')
@section('body')
<h1>CMS o'rnatish</h1><p class="m">3 qadam.</p>
<ol class="steps"><li class="on" aria-current="step">Hosting</li><li>Baza</li><li>Sayt</li></ol>
<form id="f" novalidate>
@csrf
<section class="card" data-step="0">
    <h2 tabindex="-1">Hosting tekshiruvi</h2>
    <table>@foreach ($checks as $c)<tr><th scope="row">{{ $c['label'] }}@if ($c['state'] !== 'ok')<small>{{ $c['help'] }}</small>@endif</th><td class="{{ $c['state'] }}">{{ $c['value'] }}</td></tr>@endforeach
    <tr><th scope="row">Maxfiy fayllar<small id="probe-help" hidden></small></th><td id="probe" class="warn">Tekshirilmoqda...</td></tr></table>
    <noscript><p class="msg bad">Brauzerda JavaScript'ni yoqing.</p></noscript>
    <button type="button" id="to-db" disabled>Davom etish</button>
</section>
<section class="card" data-step="1" hidden>
    <h2 tabindex="-1">Ma'lumotlar bazasi</h2><p class="m">MySQL yoki MariaDB. Bazani hosting panelida yarating.</p>
    <div class="two"><label>Host<input name="db_host" value="localhost" autocomplete="off"><small>Hostingda: localhost. Open Server'da: modul nomi, MySQL-8.4</small></label><label>Port<input name="db_port" value="3306" inputmode="numeric"></label></div>
    <label>Baza nomi<input name="db_name" autocomplete="off"></label>
    <label>Foydalanuvchi<input name="db_user" autocomplete="off"></label>
    <label>Parol<input name="db_password" type="password" autocomplete="off"><small>Open Server'da bo'sh</small></label>
    <button type="button" class="ghost" data-back>Orqaga</button><button type="button" id="check-db">Ulanish</button>
</section>
<section class="card" data-step="2" hidden>
    <h2 tabindex="-1">Sayt va administrator</h2>
    <label>Sayt nomi<input name="site_title" maxlength="120"></label>
    <fieldset><legend>Sayt tillari</legend><div class="langs">@foreach ($languages as $code => $l)<label><input type="checkbox" name="languages[]" value="{{ $code }}" @checked(in_array($code, ['uz', 'ru', 'en']))> {{ $l['name'] }}</label>@endforeach</div></fieldset>
    <label>Asosiy til<select name="default_language">@foreach ($languages as $code => $l)<option value="{{ $code }}">{{ $l['name'] }}</option>@endforeach</select><small>Keyin o'zgartirish tavsiya etilmaydi.</small></label>
    <label>Vaqt mintaqasi<select name="timezone">@foreach ($timezones as $z)<option @selected($z === 'Asia/Tashkent')>{{ $z }}</option>@endforeach</select></label>
    <label>Ismingiz<input name="admin_name" autocomplete="name"></label>
    <label>Email<input name="admin_email" type="email" autocomplete="username"></label>
    <label>Parol<input name="admin_password" type="password" autocomplete="new-password" minlength="10"><small>Kamida 10 belgi</small></label>
    <div class="langs"><label><input type="checkbox" name="demo" value="1" checked> Namuna sahifalar</label></div>
    <button type="button" class="ghost" data-back>Orqaga</button><button type="submit" id="run">O'rnatish</button>
</section>
<p class="msg" id="msg" role="status"></p>
</form>
<script>
(() => {
    const base = @json($base), blocked = @json($blocked), form = document.getElementById('f'), msg = document.getElementById('msg');
    const show = (i) => { document.querySelectorAll('[data-step]').forEach((s) => s.hidden = +s.dataset.step !== i); document.querySelectorAll('.steps li').forEach((l, n) => { l.classList.toggle('on', n <= i); n === i ? l.setAttribute('aria-current', 'step') : l.removeAttribute('aria-current'); }); say(''); document.querySelector(`[data-step="${i}"] h2`).focus(); };
    const say = (text, cls = '') => { msg.textContent = text; msg.className = 'msg ' + cls; };
    const fail = (errors) => {
        for (const [name, list] of Object.entries(errors)) {
            const input = form.elements[name.split('.')[0]];
            if (!input?.after) continue;
            const note = document.createElement('small');
            note.className = 'err'; note.id = name + '-err'; note.textContent = list[0];
            input.setAttribute('aria-invalid', 'true'); input.setAttribute('aria-describedby', note.id); input.after(note);
        }
        form.querySelector('[aria-invalid]')?.focus();
    };
    const send = async (url) => {
        form.querySelectorAll('.err').forEach((e) => e.remove());
        form.querySelectorAll('[aria-invalid]').forEach((e) => { e.removeAttribute('aria-invalid'); e.removeAttribute('aria-describedby'); });
        const r = await fetch(base + url, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
        const d = await r.json().catch(() => ({ message: 'Server xatosi (' + r.status + '). storage/logs jurnalini ko\'ring.' }));
        if (!r.ok || !d.ok) { if (d.errors) fail(d.errors); throw new Error(d.errors ? 'Belgilangan maydonlarni to\'g\'rilang.' : d.message); }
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
        if (open) { help.hidden = false; help.textContent = 'Domenni CMS\'ning "public" papkasiga yo\'naltiring (Open Server: web_root = {base_dir}\\public) yoki .htaccess\'ni yoqing. Keyin sahifani yangilang.'; }
        if (failed) { help.hidden = false; help.textContent = 'Sahifani yangilang.'; }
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
        b.disabled = true; say('O\'rnatilmoqda. Sahifani yopmang...');
        try { location.href = (await send('/install/run')).redirect; } catch (x) { say(x.message, 'bad'); b.disabled = false; }
    };
})();
</script>
@endsection
