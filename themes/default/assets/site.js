(() => {
    const burger = document.querySelector('.burger');
    burger?.addEventListener('click', () => {
        const open = burger.getAttribute('aria-expanded') !== 'true';
        burger.setAttribute('aria-expanded', open);
        document.getElementById('nav').classList.toggle('open', open);
    });
    document.querySelectorAll('form.form').forEach((form) => form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const status = form.querySelector('.form-status');
        const button = form.querySelector('button');
        form.querySelectorAll('.field-error').forEach((e) => e.remove());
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
                input.after(note);
            }
            if (data.ok) form.reset();
        } catch {
            status.textContent = form.dataset.network;
            status.classList.add('bad');
        }
        button.disabled = false;
    }));
})();
