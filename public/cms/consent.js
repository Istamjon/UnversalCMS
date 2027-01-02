/* Hisoblagichlarni yuklash va cookie roziligi. Sozlama sahifadagi #cms-tracking ichida (App\Cms\Theme\Tracking). */
(() => {
    const box = document.getElementById('cms-tracking');
    if (! box || window.cmsConsent) return;
    const config = JSON.parse(box.textContent), ask = config.consent, words = config.words || {};
    const NAME = 'cms_consent', loaded = {};

    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };

    const script = (src) => {
        const s = document.createElement('script');
        s.async = true;
        s.src = src;
        document.head.append(s);
    };
    const once = (key, run) => { if (! loaded[key]) { loaded[key] = true; run(); } };

    /* cms_consent=versiya:statistics.marketing */
    const read = () => {
        const [version, list = ''] = decodeURIComponent((document.cookie.match(/(?:^|; )cms_consent=([^;]*)/) || [])[1] || '').split(':');
        return ! ask ? ['statistics', 'marketing'] : version === ask.version ? list.split('.').filter(Boolean) : null;
    };
    const write = (list) => {
        document.cookie = `${NAME}=${encodeURIComponent(ask.version + ':' + list.join('.'))}; path=/; max-age=${180 * 86400}; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
    };

    const modes = (given) => {
        const on = (name) => given.includes(name) ? 'granted' : 'denied';
        return { analytics_storage: on('statistics'), ad_storage: on('marketing'), ad_user_data: on('marketing'), ad_personalization: on('marketing') };
    };
    const run = (given) => {
        // Google teglari yuklanishidan oldin nimaga ruxsat borligini biladi (Consent Mode v2)
        if (ask) once('default', () => window.gtag('consent', 'default', modes([])));
        if (ask) window.gtag('consent', 'update', modes(given));
        if (config.ga && given.includes('statistics')) once('ga', () => {
            window.gtag('js', new Date());
            window.gtag('config', config.ga);
            script('https://www.googletagmanager.com/gtag/js?id=' + config.ga);
        });
        if (config.metrika && given.includes('statistics')) once('metrika', () => {
            window.ym = window.ym || function () { (window.ym.a = window.ym.a || []).push(arguments); };
            window.ym.l = Date.now();
            window.ym(Number(config.metrika), 'init', { clickmap: true, trackLinks: true, accurateTrackBounce: true, webvisor: config.webvisor });
            script('https://mc.yandex.ru/metrika/tag.js');
        });
        if (config.gtm && given.length) once('gtm', () => {
            window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
            script('https://www.googletagmanager.com/gtm.js?id=' + config.gtm);
        });
        // O'z HTML kodidagi <script type="text/plain" data-consent="statistics"> ham shu yerda ishga tushadi
        document.querySelectorAll('script[type="text/plain"][data-consent]').forEach((old) => {
            if (! given.includes(old.dataset.consent)) return;
            const live = document.createElement('script');
            for (const { name, value } of old.attributes) if (name !== 'type' && name !== 'data-consent') live.setAttribute(name, value);
            if (old.dataset.type) live.type = old.dataset.type;
            live.text = old.text;
            old.replaceWith(live);
        });
    };

    /* Rozilik qaytarib olinsa, hisoblagich cookie'lari ham o'chadi */
    const forget = () => {
        const host = location.hostname.split('.');
        document.cookie.split('; ').map((c) => c.split('=')[0]).filter((name) => /^(_ga|_gid|_gat|_gcl|_ym|_dc_gtm)/.test(name)).forEach((name) => {
            document.cookie = `${name}=; path=/; max-age=0`;
            for (let i = 0; i < host.length - 1; i++) document.cookie = `${name}=; path=/; domain=.${host.slice(i).join('.')}; max-age=0`;
        });
    };
    const decide = (list) => {
        const before = read() || [];
        write(list);
        close();
        if (before.some((name) => ! list.includes(name))) {
            forget();
            location.reload(); // ishlab turgan hisoblagichni boshqacha to'xtatib bo'lmaydi
            return;
        }
        run(list);
    };

    let panel = null, back = null;
    const close = () => {
        if (! panel) return;
        panel.remove();
        panel = null;
        if (back) back.focus();
        back = null;
    };
    const el = (tag, props = {}, ...children) => {
        const node = Object.assign(document.createElement(tag), props);
        node.append(...children);
        return node;
    };
    const styles = () => new Promise((done) => {
        if (loaded.css) return done();
        loaded.css = true;
        const link = el('link', { rel: 'stylesheet', href: config.css, onload: done, onerror: done });
        document.head.append(link);
    });
    const open = async (from = null) => {
        if (panel || ! ask) return;
        const given = read(), many = ask.purposes.length > 1;
        const text = el('p', {}, ask.text);
        if (ask.policy) text.append(' ', el('a', { href: ask.policy.url }, ask.policy.label));
        const list = el('fieldset', { hidden: ! (many && from) }, el('legend', { className: 'cc-sr' }, words.choose),
            el('label', {}, el('input', { type: 'checkbox', checked: true, disabled: true }), el('span', {}, words.needed)),
            ...ask.purposes.map((name) => el('label', {}, el('input', { type: 'checkbox', value: name, checked: (given || []).includes(name) }), el('span', {}, words[name]))));
        const save = el('button', { type: 'button', hidden: list.hidden, onclick: () => decide([...list.querySelectorAll('input:checked')].map((i) => i.value).filter((v) => ask.purposes.includes(v))) }, words.save);
        const more = el('button', { type: 'button', className: 'cc-more', hidden: ! many || ! list.hidden, onclick: () => {
            list.hidden = save.hidden = false;
            more.hidden = true;
            list.querySelector('input:not(:disabled)').focus();
        } }, words.choose);
        const title = el('h2', { id: 'cms-consent-title', tabIndex: -1 }, words.title);
        panel = el('section', { id: 'cms-consent' }, title, text, list, el('div', { className: 'cc-buttons' },
            el('button', { type: 'button', onclick: () => decide([]) }, words.reject),
            el('button', { type: 'button', onclick: () => decide([...ask.purposes]) }, words.accept), save, more));
        panel.setAttribute('aria-labelledby', 'cms-consent-title');
        panel.addEventListener('keydown', (e) => { if (e.key === 'Escape' && read()) close(); });
        const made = panel;
        await styles();
        if (panel !== made) return;
        document.body.append(panel);
        if (from) {
            back = from;
            title.focus();
        }
    };

    window.cmsConsent = { open: () => open(document.activeElement), given: () => read() || [] };
    document.addEventListener('click', (e) => {
        const link = e.target.closest && e.target.closest('a[href$="#cookies"],[data-cookies]');
        if (! link || ! ask) return;
        e.preventDefault();
        open(link);
    });

    const given = read();
    if (given) run(given);
    if (ask) {
        // Temada havola bo'lmasa ham, tashrifchi javobini o'zgartira olsin
        if (! document.querySelector('a[href$="#cookies"],[data-cookies]')) styles().then(() => document.body.append(el('a', { href: '#cookies', className: 'cms-cookies' }, words.settings)));
        if (! given) open();
    }
})();
