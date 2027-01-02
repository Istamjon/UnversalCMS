/* Sayt formalari: bosqichlar, yuborish va xatolar. Tekshiruvni har bosqichda server qiladi (FormSubmitter). */
(() => {
    const init = (form, start = 0) => {
        if (form.cmsReady) return;
        form.cmsReady = true;
        const $ = (s) => form.querySelector(s), all = (s) => [...form.querySelectorAll(s)];
        const steps = all('.cf-step'), status = $('.cf-status'), last = steps.length - 1, buttons = all('.cf-button');
        let now = 0, busy = false;

        // Xabarlar brauzer tilida emas, sayt tilida chiqsin
        form.noValidate = true;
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
        const send = async (url, step) => {
            const body = new FormData(form);
            if (step !== null) body.set('step', step);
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
            busy = true;
            buttons.forEach((b) => { b.disabled = true; });
            say(final ? form.dataset.sending : '');
            let data;
            try {
                data = await send(final ? form.action : form.dataset.stepUrl, final ? null : now);
            } catch {
                data = { ok: false, message: form.dataset.network };
            }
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
