@extends('install.layout')
@section('body')
<h1>{{ __('install.title') }}</h1><p class="m">{{ __('install.steps_count') }}</p>
<ol class="steps">@foreach (__('install.steps') as $name)<li @if ($loop->first) class="on" aria-current="step" @endif>{{ $name }}</li>@endforeach</ol>
<form id="f" novalidate>
@csrf
<input type="hidden" name="lang" value="{{ app()->getLocale() }}">
<section class="card" data-step="0">
    <h2 tabindex="-1">{{ __('install.hosting') }}</h2>
    <table>@foreach ($checks as $c)<tr><th scope="row">{{ __($c['label']) }}@if ($c['state'] !== 'ok')<small>{{ $c['help'] }}</small>@endif</th><td class="{{ $c['state'] }}">{{ $c['value'] }}</td></tr>@endforeach
    <tr><th scope="row">{{ __('install.secrets') }}<small id="probe-help" hidden></small></th><td id="probe" class="warn">{{ __('install.js.checking') }}</td></tr></table>
    <noscript><p class="msg bad">{{ __('install.javascript') }}</p></noscript>
    <button type="button" id="to-db" disabled>{{ __('install.next') }}</button>
</section>
<section class="card" data-step="1" hidden>
    <h2 tabindex="-1">{{ __('install.database') }}</h2><p class="m">{{ __('install.database_text') }}</p>
    <div class="two"><label>{{ __('install.db_host') }}<input name="db_host" value="localhost" autocomplete="off"><small>{{ __('install.db_host_help') }}</small></label><label>{{ __('install.db_port') }}<input name="db_port" value="3306" inputmode="numeric"></label></div>
    <label>{{ __('install.db_name') }}<input name="db_name" autocomplete="off"></label>
    <label>{{ __('install.db_user') }}<input name="db_user" autocomplete="off"></label>
    <label>{{ __('install.db_password') }}<input name="db_password" type="password" autocomplete="off"><small>{{ __('install.db_password_help') }}</small></label>
    <button type="button" class="ghost" data-back>{{ __('install.back') }}</button><button type="button" id="check-db">{{ __('install.connect') }}</button>
</section>
<section class="card" data-step="2" hidden>
    <h2 tabindex="-1">{{ __('install.site') }}</h2>
    <label>{{ __('install.site_title') }}<input name="site_title" maxlength="120"></label>
    <fieldset><legend>{{ __('install.languages') }}</legend><div class="langs">@foreach ($languages as $code => $l)<label><input type="checkbox" name="languages[]" value="{{ $code }}" @checked(in_array($code, ['uz', 'ru', 'en']))> {{ $l['name'] }}</label>@endforeach</div></fieldset>
    <label>{{ __('install.default_language') }}<select name="default_language">@foreach ($languages as $code => $l)<option value="{{ $code }}" @selected($code === app()->getLocale())>{{ $l['name'] }}</option>@endforeach</select><small>{{ __('install.default_language_help') }}</small></label>
    <label>{{ __('install.timezone') }}<select name="timezone">@foreach ($timezones as $z)<option @selected($z === 'Asia/Tashkent')>{{ $z }}</option>@endforeach</select></label>
    <label>{{ __('install.admin_name') }}<input name="admin_name" autocomplete="name"></label>
    <label>{{ __('install.admin_email') }}<input name="admin_email" type="email" autocomplete="username"></label>
    <label>{{ __('install.admin_password') }}<input name="admin_password" type="password" autocomplete="new-password" minlength="10"><small>{{ __('install.admin_password_help') }}</small></label>
    <div class="langs"><label><input type="checkbox" name="demo" value="1" checked> {{ __('install.demo') }}</label></div>
    <button type="button" class="ghost" data-back>{{ __('install.back') }}</button><button type="submit" id="run">{{ __('install.run') }}</button>
</section>
<p class="msg" id="msg" role="status"></p>
</form>
<script type="application/json" id="texts">@json(__('install.js'))</script>
<script>
(() => {
    const base = @json($base), blocked = @json($blocked), $ = (id) => document.getElementById(id);
    let t, form, step = 0, reached = 0, probe = null, busy = false;

    const say = (text, cls = '') => { $('msg').textContent = text; $('msg').className = 'msg ' + cls; };
    const show = (i) => {
        step = i; reached = Math.max(reached, i);
        document.querySelectorAll('[data-step]').forEach((s) => s.hidden = +s.dataset.step !== i);
        document.querySelectorAll('.steps li').forEach((l, n) => { l.classList.toggle('on', n <= i); n === i ? l.setAttribute('aria-current', 'step') : l.removeAttribute('aria-current'); });
        say('');
    };
    const go = (i) => { show(i); document.querySelector(`[data-step="${i}"] h2`).focus(); };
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
        const r = await fetch(base + url, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } }).catch(() => { throw new Error(t.network); });
        const d = await r.json().catch(() => ({}));
        if (r.ok && d.ok) return d;
        if (d.errors) fail(d.errors);
        // Faqat o'rnatgichning o'z xabari tarjima qilingan, freymvorkniki (419, 404, 500) inglizcha keladi.
        throw new Error(d.errors ? t.fix : d.ok === false ? d.message : r.status === 419 ? t.expired : t.server.replace(':status', r.status));
    };
    const showProbe = () => {
        if (!probe) return;
        const help = $('probe-help');
        $('probe').textContent = t[probe]; $('probe').className = probe === 'closed' ? 'ok' : 'bad';
        help.textContent = t[probe + '_help'] ?? ''; help.hidden = probe === 'closed';
        $('to-db').disabled = probe !== 'closed' || blocked;
    };
    const mount = () => {
        t = JSON.parse($('texts').textContent); form = $('f');
        $('to-db').onclick = () => go(1);
        document.querySelectorAll('[data-back]').forEach((b) => b.onclick = () => go(step - 1));
        $('check-db').onclick = async (e) => {
            if (busy) return;
            busy = e.target.disabled = true; say(t.checking);
            try { await send('/install/database'); go(2); } catch (x) { say(x.message, 'bad'); }
            busy = e.target.disabled = false;
        };
        form.onsubmit = async (e) => {
            e.preventDefault(); const b = $('run');
            if (step !== 2 || busy) return;
            busy = b.disabled = true; say(t.installing);
            try { location.href = (await send('/install/run')).redirect; } catch (x) { say(x.message, 'bad'); busy = b.disabled = false; }
        };
        document.querySelectorAll('.locales a').forEach((a) => a.onclick = (e) => { if (!e.ctrlKey && !e.metaKey && !e.shiftKey) { e.preventDefault(); change(a); } });
        showProbe();
    };
    // Til almashganda sahifa qayta yuklanmaydi: qadam va yozilgan maydonlar (parol ham) faqat shu oynada qoladi.
    const change = async (link) => {
        if (busy || link.hasAttribute('aria-current')) return;
        busy = true;
        try {
            const r = await fetch(link.href, { cache: 'no-store' });
            const page = new DOMParser().parseFromString(await r.text(), 'text/html');
            if (!r.ok || !page.getElementById('f')) throw new Error();
            const edited = (f) => reached === 2 || (f.type === 'checkbox' ? f.checked !== f.defaultChecked : f.options ? !f.selectedOptions[0].defaultSelected : f.value !== f.defaultValue);
            const kept = [...form.elements].map((f, i) => f.name && f.type !== 'hidden' && edited(f) ? [i, f.type === 'checkbox' ? f.checked : f.value] : null).filter(Boolean);
            document.title = page.title; document.documentElement.lang = page.documentElement.lang;
            document.querySelector('main').replaceWith(page.querySelector('main'));
            history.replaceState(null, '', link.href);
            mount(); show(step);
            kept.forEach(([i, value]) => { const f = form.elements[i]; f.type === 'checkbox' ? f.checked = value : f.value = value; });
            document.querySelector('.locales [aria-current]').focus();
        } catch { say(t.network, 'bad'); }
        busy = false;
    };

    mount();
    // .env tashqaridan ochilsa, parollar internetga chiqadi: bunday holatda o'rnatish to'xtaydi.
    (async () => {
        let open = false, failed = false;
        for (const url of new Set([base + '/.env', base + '/../.env', base + '/../.env.example', '/.env', '/.env.example', '/composer.json', base + '/../composer.json'])) {
            try {
                const r = await fetch(url, { cache: 'no-store', redirect: 'manual' });
                if (r.status === 200 && /APP_KEY=|"laravel\/framework"/.test(await r.text())) open = true;
            } catch { failed = true; }
        }
        probe = open ? 'open' : failed ? 'unknown' : 'closed';
        showProbe();
    })();
})();
</script>
@endsection
