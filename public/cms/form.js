/* Sayt formalari: bosqichlar, yuborish va xatolar. Tekshiruvni har bosqichda server qiladi (FormSubmitter). */
(() => {
    /* Captcha skripti sahifa ochilganda emas, forma ko'ringanda yuklanadi. Uch xizmatning ham buyruqlari bir xil: render, getResponse, reset */
    let waiting = null;
    const library = (src) => waiting ??= new Promise((done) => {
        window.cmsCaptchaReady = done;
        const s = document.createElement('script');
        s.src = src;
        s.async = true;
        s.onerror = () => done(false);
        document.head.append(s);
    });
    const captcha = (box) => {
        if (! box) return null;
        const api = () => window[box.dataset.object];
        let id = null, failed = false;
        const load = async () => {
            failed = await library(box.dataset.script) === false;
            if (! failed && id === null) id = api().render(box, { sitekey: box.dataset.key, language: box.dataset.lang, theme: getComputedStyle(box).colorScheme.startsWith('dark') ? 'dark' : 'light' });
        };
        new IntersectionObserver((seen, watch) => {
            if (! seen.some((s) => s.isIntersecting)) return;
            watch.disconnect();
            load();
        }, { rootMargin: '300px' }).observe(box.closest('form'));
        return {
            text: box.dataset.say,
            // Skript yuklanmagan bo'lsa ham yuboriladi: oxirgi so'zni server aytadi
            ready: () => failed || id !== null && !! api().getResponse(id),
            reset: () => id !== null && api().reset(id),
        };
    };

    const init = (form, start = 0) => {
        if (form.cmsReady) return;
        form.cmsReady = true;
        const $ = (s) => form.querySelector(s), all = (s) => [...form.querySelectorAll(s)];
        const steps = all('.cf-step'), status = $('.cf-status'), last = steps.length - 1, buttons = all('.cf-button');
        let now = 0, busy = false;

        // Xabarlar brauzer tilida emas, sayt tilida chiqsin
        form.noValidate = true;
        const guard = captcha($('.cf-captcha'));
        const go = (to, focus = true) => {
            now = Math.min(Math.max(to, 0), last);
            if (! last) return;
            $('.cf-progress').hidden = false;
            steps.forEach((s, i) => { s.hidden = i !== now; });
            all('.cf-progress li').forEach((li, i) => {
                li.classList.toggle('is-done', i < now);
                i === now ? li.setAttribute('aria-current', 'step') : li.removeAttribute('aria-current');
            });
            all('.cf-progress p').forEach((p, i) => { p.hidden = i !== now; });
            const bar = $('.cf-bar i');
            if (bar) bar.style.width = `${(now + 1) / (last + 1) * 100}%`;
            $('.cf-back').hidden = now === 0;
            $('.cf-next').hidden = now === last;
            $('.cf-send').hidden = now !== last;
            if ($('.cf-captcha')) $('.cf-captcha').hidden = now !== last;
            if (focus) {
                steps[now].focus({ preventScroll: true });
                if (form.getBoundingClientRect().top < 0) form.scrollIntoView({ block: 'start' });
            }
        };
        const say = (text, kind = '') => {
            status.textContent = text;
            status.className = `cf-status ${kind}`;
        };
        const clear = () => {
            all('.cf-error').forEach((e) => e.remove());
            all('[aria-invalid]').forEach((e) => e.removeAttribute('aria-invalid'));
            all('[data-described]').forEach((e) => {
                e.dataset.described ? e.setAttribute('aria-describedby', e.dataset.described) : e.removeAttribute('aria-describedby');
                delete e.dataset.described;
            });
        };
        const show = (errors) => {
            let first;
            for (const [key, list] of Object.entries(errors ?? {})) {
                const field = form.querySelector(`[data-field="${CSS.escape(key)}"]`), inputs = field?.querySelectorAll('input,select,textarea');
                if (! inputs?.length) continue;
                const note = document.createElement('small');
                note.className = 'cf-error';
                note.id = `${form.id}-${key}-error`;
                note.textContent = [].concat(list)[0];
                field.querySelector('.cf-control').append(note);
                const owner = field.hasAttribute('role') ? field : inputs[0], old = owner.getAttribute('aria-describedby') ?? '';
                owner.dataset.described = old;
                owner.setAttribute('aria-describedby', `${note.id} ${old}`.trim());
                inputs.forEach((i) => i.setAttribute('aria-invalid', 'true'));
                if (! first || inputs[0].compareDocumentPosition(first) & Node.DOCUMENT_POSITION_FOLLOWING) first = inputs[0];
            }
            first?.focus();
        };
        const done = (text) => {
            form.reset();
            $('.cf-body').hidden = true;
            say(text, 'is-done');
            status.focus({ preventScroll: true });
            status.scrollIntoView({ block: 'nearest' });
        };
        /* Fayl yuklanishidan oldin tekshiriladi: odam katta faylni oxirigacha kutib, keyin xato olmasin */
        const files = (root) => [...root.querySelectorAll('input[type=file]')];
        const wrong = (root) => {
            const errors = {};
            files(root).forEach((input) => {
                const say = JSON.parse(input.dataset.say), list = [...input.files], types = input.accept.split(',');
                const error = ! list.length ? (input.required ? say.required : '')
                    : list.length > Number(input.dataset.count) ? say.count
                    : list.some((f) => ! types.includes('.' + f.name.split('.').pop().toLowerCase())) ? say.type
                    : list.some((f) => f.size > Number(input.dataset.size)) ? say.size : '';
                if (error) errors[input.closest('[data-field]').dataset.field] = [error];
            });
            const all = files(form), total = all.flatMap((i) => [...i.files]).reduce((sum, f) => sum + f.size, 0);
            if (! Object.keys(errors).length && total > Number(form.dataset.total) * .98) errors[all.find((i) => i.files.length).closest('[data-field]').dataset.field] = [JSON.parse(all[0].dataset.say).size];
            return errors;
        };
        const send = async (url, step) => {
            const body = new FormData(form);
            if (step !== null) {
                body.set('step', step);
                files(form).forEach((i) => body.delete(i.name));
            }
            const response = await fetch(url, { method: 'POST', body, headers: { Accept: 'application/json' } });
            if (response.status === 429) return { ok: false, message: form.dataset.busy };
            const data = await response.json();
            if (typeof data.ok !== 'boolean') throw new Error(response.status);
            return data;
        };

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (busy) return;
            const final = now === last;
            clear();
            if ('preview' in form.dataset) return final ? done(form.dataset.preview) : go(now + 1);
            const bad = wrong(steps[now]);
            if (final && guard && ! guard.ready()) {
                say(guard.text, 'is-bad');
                return show(bad);
            }
            busy = true;
            buttons.forEach((b) => { b.disabled = true; });
            // Faylda xato bo'lsa, yakuniy so'rov o'rniga faqat shu bosqich tekshiriladi: hech narsa saqlanmaydi
            const whole = final && ! Object.keys(bad).length;
            say(whole ? form.dataset.sending : '');
            let data;
            try {
                data = await send(whole ? form.action : form.dataset.stepUrl, whole ? null : now);
            } catch {
                data = { ok: false, message: form.dataset.network };
            }
            // Shu bosqichdagi fayl xatosi serverning javobiga qo'shiladi, hammasi birdan ko'rinsin
            if (Object.keys(bad).length && (data.ok || data.errors)) data = { ...data, ok: false, message: data.message || form.dataset.check, errors: { ...data.errors, ...bad } };
            if (whole && ! data.ok) guard?.reset();
            busy = false;
            buttons.forEach((b) => { b.disabled = false; });
            // Xabarlar fonda ketadi, odam ularni kutmaydi
            if (data.ok && final && form.dataset.pulse) fetch(form.dataset.pulse, { method: 'POST', keepalive: true }).catch(() => {});
            if (data.ok && final) return data.redirect ? location.assign(data.redirect) : done(data.message);
            if (data.ok) {
                say('');
                return go(now + 1);
            }
            say(data.message, 'is-bad');
            if (Number.isInteger(data.step) && data.step !== now) go(data.step, false);
            show(data.errors);
        });
        $('.cf-back')?.addEventListener('click', () => {
            clear();
            say('');
            go(now - 1);
        });
        go(start, false);
        form.cmsStep = () => now;
        form.cmsGo = go;
    };

    window.cmsForms = { init };
    const run = () => document.querySelectorAll('.cms-form').forEach((form) => init(form));
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', run) : run();
})();
