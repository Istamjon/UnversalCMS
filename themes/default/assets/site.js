(() => {
    const burger = document.querySelector('.burger');
    const nav = document.getElementById('nav');
    const toggle = (open) => {
        burger.setAttribute('aria-expanded', open);
        nav.classList.toggle('open', open);
    };
    burger?.addEventListener('click', () => toggle(burger.getAttribute('aria-expanded') !== 'true'));
    nav?.addEventListener('click', (e) => e.target.closest('a') && toggle(false));
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape' || !nav?.classList.contains('open')) return;
        toggle(false);
        burger.focus();
    });
    // Ichki menyu ekrandan chiqib ketsa, chapga ochiladi. Escape ochiq ichki menyuni yopadi.
    const menu = document.querySelector('.menu');
    const flip = () => menu?.querySelectorAll('.has-sub').forEach((li) => {
        li.classList.remove('flip');
        li.classList.toggle('flip', li.lastElementChild.getBoundingClientRect().right > document.documentElement.clientWidth);
    });
    flip();
    ['load', 'resize'].forEach((name) => addEventListener(name, flip));
    document.addEventListener('keydown', (e) => e.key === 'Escape' && ! nav?.classList.contains('open') && menu?.classList.add('shut'));
    ['mouseover', 'focusin'].forEach((name) => menu?.addEventListener(name, () => menu.classList.remove('shut')));
    document.querySelectorAll('form.form').forEach((form) => {
        // Xabarlar brauzer tilida emas, sayt tilida chiqsin: tekshiruvni server qiladi.
        form.noValidate = true;
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const status = form.querySelector('.form-status');
            const button = form.querySelector('button');
            form.querySelectorAll('.field-error').forEach((e) => e.remove());
            form.querySelectorAll('[aria-invalid]').forEach((e) => { e.removeAttribute('aria-invalid'); e.removeAttribute('aria-describedby'); });
            status.textContent = form.dataset.sending;
            status.className = 'form-status';
            button.disabled = true;
            try {
                const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
                const data = await response.json();
                status.textContent = data.message;
                status.classList.add(data.ok ? 'ok' : 'bad');
                for (const [name, list] of Object.entries(data.errors || {})) {
                    const input = form.elements[name];
                    if (!input?.after) continue;
                    const note = document.createElement('small');
                    note.className = 'field-error';
                    note.textContent = list[0];
                    note.id = `${name}-error`;
                    input.setAttribute('aria-invalid', 'true');
                    input.setAttribute('aria-describedby', note.id);
                    input.after(note);
                }
                form.querySelector('[aria-invalid]')?.focus();
                if (data.ok) form.reset();
            } catch {
                status.textContent = form.dataset.network;
                status.classList.add('bad');
            }
            button.disabled = false;
        });
    });
})();
