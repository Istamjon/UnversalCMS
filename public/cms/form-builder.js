/* Forma quruvchi (filament/form-builder.blade.php). Har maydon va bosqich brauzerda o'z id siga ega, saqlashda u tushib qoladi. */
document.addEventListener('alpine:init', () => Alpine.data('cmsFormBuilder', (config) => {
    let next = 0, call = 0, timer, pause, box, past = [];
    const plain = (v) => JSON.parse(JSON.stringify(v));
    const words = (text) => Object.fromEntries(Object.entries(text ?? {}).filter(([, v]) => v?.trim?.()).sort());
    const stamp = (steps) => plain(steps).map((s) => ({ ...s, id: `s${++next}`, fields: s.fields.map((f) => ({ ...f, id: `f${++next}` })) }));
    const bare = (d) => JSON.stringify({
        steps: d.steps.map((s) => ({ title: words(s.title), fields: s.fields.map(({ id, ...f }) => Object.fromEntries(Object.entries({ ...f, label: words(f.label), placeholder: words(f.placeholder), help: words(f.help), link: words(f.link), min: `${f.min ?? ''}`, max: `${f.max ?? ''}`, options: f.options.map((o) => ({ key: o.key, label: words(o.label) })) }).sort())) })),
        settings: Object.fromEntries(Object.entries(d.settings).map(([k, v]) => [k, k !== 'telegram' && v && typeof v === 'object' ? words(v) : v]).sort()),
        style: Object.fromEntries(Object.entries(d.style).sort()),
    });
    const { types, limits, texts, presets, blanks, hooks } = config;
    const route = ['redirect', 'recipients', 'token', 'chats'], tabOf = (key) => key === 'css' ? 'style' : route.includes(key) ? 'settings' : 'fields';
    let source = { steps: config.steps, settings: config.settings, style: config.style };

    return {
        types, limits, texts, presets, hooks,
        mode: 'code', dim: [], chats: [], trying: false, tried: {},
        steps: stamp(source.steps), settings: plain(source.settings), style: plain(source.style),
        tab: 'fields', picked: null, errors: {}, said: '', dragging: false, saving: false, saved: '',
        at: 0, top: 0, aim: null,
        screen: window.innerWidth > 640 ? 'desktop' : 'phone', scheme: 'light', locale: config.main, fixed: {},

        init() {
            box = this.$root;
            this.saved = bare(plain(this.data()));
            this.forget();
            this.leave = (e) => this.dirty && e.preventDefault();
            window.addEventListener('beforeunload', this.leave);
            Alpine.effect(() => {
                // Ro'yxat to'liq o'qiladi, shunda har qanday o'zgarish ko'rinishni yangilaydi
                JSON.stringify(this.data()), this.locale;
                clearTimeout(pause);
                pause = setTimeout(() => this.note(), 350);
                if (this.tab !== 'style') return;
                clearTimeout(timer);
                timer = setTimeout(() => this.draw(), 180);
            });
            // Tor ustunda ham kompyuter ko'rinishi chiqsin: sahifa keng chiziladi, keyin kichraytiriladi
            this.sizes = new ResizeObserver(([{ contentRect }]) => contentRect.width && this.$refs.frame.parentElement.style.setProperty('--k', Math.min(1, contentRect.width / 800)));
            this.sizes.observe(this.$refs.frame.parentElement);
            this.$watch('scheme', () => {
                this.paint();
                this.draw();
            });
        },
        destroy() {
            clearTimeout(timer);
            clearTimeout(pause);
            this.sizes.disconnect();
            window.removeEventListener('beforeunload', this.leave);
        },
        data() {
            return { steps: this.steps, settings: this.settings, style: this.style };
        },
        /* Qaytarish: holat nusxalari, ketma-ket yozish bitta qadam */
        forget() {
            past = [JSON.stringify(this.data())];
            this.at = this.top = 0;
        },
        note() {
            const now = JSON.stringify(this.data());
            if (now === past[this.at]) return;
            past = [...past.slice(0, this.at + 1), now].slice(-60);
            this.at = this.top = past.length - 1;
        },
        travel(by) {
            this.note();
            if (! past[this.at + by]) return;
            this.at += by;
            Object.assign(this, JSON.parse(past[this.at]), { errors: {} });
            if (! this.current) this.picked = null;
            this.said = by < 0 ? texts.undone : texts.redone;
        },
        /* Matn maydonida brauzerning o'z qaytarishi ishlaydi */
        keys(e) {
            if (! (e.ctrlKey || e.metaKey) || e.altKey || ! ['z', 'y'].includes(e.key.toLowerCase())) return;
            if (e.target.closest?.('.cm-editor, textarea, [role=dialog], input:not([type=checkbox], [type=range], [type=color])')) return;
            e.preventDefault();
            this.travel(e.key.toLowerCase() === 'y' || e.shiftKey ? 1 : -1);
        },
        get dirty() {
            return bare(plain(this.data())) !== this.saved;
        },
        get count() {
            return this.steps.reduce((n, s) => n + s.fields.length, 0);
        },
        get full() {
            return this.count >= limits.fields;
        },
        get hasContacts() {
            const all = this.steps.flatMap((s) => s.fields.map((f) => f.type));
            return all.includes('tel') && all.includes('email');
        },
        get current() {
            if (! this.picked) return null;
            const index = this.steps.findIndex((s) => s.id === this.picked);
            if (index >= 0) return { step: this.steps[index], index };
            const at = this.find(this.picked);
            return at ? { field: at.field } : null;
        },
        /* Ro'yxatdan bosilgan maydon tushadigan bosqich */
        get target() {
            return this.steps.find((s) => s.id === this.aim) ?? this.steps[this.steps.length - 1];
        },
        say: (text) => text[config.main]?.trim() || Object.values(text).find((v) => v?.trim()) || '',
        stepName(i) {
            return texts.step.replace(':value', i + 1);
        },
        isChoice: (field) => ['select', 'radio', 'checks'].includes(field.type),
        bad(tab) {
            return Object.keys(this.errors).some((key) => tabOf(key) === tab);
        },

        /* Tanlash */
        select(id) {
            this.picked = id;
            this.aim = this.find(id)?.step.id ?? id;
            this.$nextTick(() => {
                const head = box.querySelector('.cms-fb-side [data-focus]');
                this.$refs.side.scrollTop = 0;
                head?.focus({ preventScroll: true });
                if (getComputedStyle(this.$refs.side).position === 'static') this.$refs.side.scrollIntoView({ block: 'start' });
            });
        },
        close() {
            const id = this.picked;
            this.picked = null;
            this.$nextTick(() => {
                const back = box.querySelector(`[data-id="${id}"] .cms-fb-field`);
                back?.focus({ preventScroll: true });
                back?.scrollIntoView({ block: 'nearest' });
            });
        },

        /* Maydonlar */
        find(id) {
            for (const [s, step] of this.steps.entries()) {
                const index = step.fields.findIndex((f) => f.id === id);
                if (index >= 0) return { field: step.fields[index], step, s, index };
            }
        },
        freeKey(base) {
            const used = this.steps.flatMap((s) => s.fields.map((f) => f.key));
            for (let n = 1; ; n++) if (! used.includes(`${base}_${n}`)) return `${base}_${n}`;
        },
        make(type) {
            return { ...plain(blanks[type]), id: `f${++next}`, key: this.freeKey(type) };
        },
        add(type, step = null, index = null) {
            if (this.full) return;
            const field = this.make(type);
            step ??= this.target;
            step.fields.splice(index ?? step.fields.length, 0, field);
            delete this.errors[step.id];
            this.tell(field.id);
            this.$nextTick(() => box.querySelector(`[data-id="${field.id}"]`)?.scrollIntoView({ block: 'nearest' }));
        },
        copy(id) {
            const { field, step, index } = this.find(id), twin = { ...plain(field), id: `f${++next}`, key: this.freeKey(field.type) };
            step.fields.splice(index + 1, 0, twin);
            this.picked = twin.id;
            this.tell(twin.id);
        },
        remove(id) {
            const { step, index } = this.find(id);
            step.fields.splice(index, 1);
            delete this.errors[id];
            this.picked = null;
            this.said = texts.removed;
            const near = step.fields[index] ?? step.fields[index - 1];
            this.$nextTick(() => box.querySelector(near ? `[data-id="${near.id}"] .cms-fb-field` : '.cms-fb-palette button')?.focus({ preventScroll: true }));
        },
        can(id, by) {
            const at = this.find(id);
            return !! at && (at.index + by >= 0 && at.index + by < at.step.fields.length || !! this.steps[at.s + by]);
        },
        /* Bosqich chetiga kelganda qo'shni bosqichga o'tadi */
        move(id, by) {
            if (! this.can(id, by)) return;
            const { field, step, s, index } = this.find(id), to = index + by;
            step.fields.splice(index, 1);
            if (to >= 0 && to <= step.fields.length) step.fields.splice(to, 0, field);
            else this.steps[s + by].fields.splice(by < 0 ? this.steps[s + by].fields.length : 0, 0, field);
            this.tell(id);
        },
        key(e, id) {
            const by = { ArrowUp: -1, ArrowLeft: -1, ArrowDown: 1, ArrowRight: 1 }[e.key];
            if (! by) return;
            e.preventDefault();
            this.move(id, by);
            this.$nextTick(() => box.querySelector(`[data-grip="${id}"]`)?.focus());
        },
        tell(id) {
            const { field, step, s, index } = this.find(id);
            this.said = `${this.say(field.label)}: ${this.steps.length > 1 ? this.stepName(s) + ', ' : ''}${index + 1} / ${step.fields.length}`;
        },
        swap(list, i, by) {
            const [item] = list.splice(i, 1);
            list.splice(i + by, 0, item);
        },
        addOption() {
            const list = this.current.field.options;
            if (list.length >= limits.options) return;
            let n = 1;
            while (list.some((o) => o.key === `o${n}`)) n++;
            list.push({ key: `o${n}`, label: {} });
            this.$nextTick(() => [...box.querySelectorAll('.cms-fb-option')].pop()?.querySelector('input').focus());
        },

        /* Ustunlar: uzun matnlar to'liq kenglikda qoladi */
        wide: (field) => ['textarea', 'note', 'consent'].includes(field.type),
        columns(step, span) {
            step.fields.forEach((f) => { f.span = this.wide(f) ? 12 : span; });
        },
        columnsOf(step) {
            const spans = new Set(step.fields.filter((f) => ! this.wide(f)).map((f) => f.span));
            return spans.size === 1 ? [...spans][0] : spans.size ? 0 : 12;
        },

        /* Bosqichlar */
        addStep() {
            const step = { id: `s${++next}`, title: {}, fields: [] };
            this.steps.push(step);
            this.select(step.id);
        },
        removeStep(i) {
            const [step] = this.steps.splice(i, 1), near = this.steps[i - 1] ?? this.steps[0];
            delete this.errors[step.id];
            if (near) i > 0 ? near.fields.push(...step.fields) : near.fields.unshift(...step.fields);
            this.picked = null;
        },

        /* Surish: elementni joyiga qaytaramiz, ro'yxatni Alpine o'zi chizadi */
        palette(el) {
            Sortable.create(el, { group: { name: 'cms-form', pull: 'clone', put: false }, sort: false, draggable: 'button', forceFallback: true, fallbackOnBody: true, fallbackTolerance: 6, delay: 150, delayOnTouchOnly: true, ghostClass: 'is-ghost', onChoose: ({ item }) => item.setAttribute('x-ignore', ''), onUnchoose: ({ item }) => item.removeAttribute('x-ignore') });
        },
        sortable(el) {
            const self = this, rows = (list) => [...list.children].filter((c) => c.matches('li'));
            const step = (list) => self.steps.find((s) => s.id === list.dataset.step);
            Sortable.create(el, {
                group: { name: 'cms-form', put: (to, from, item) => ! item.dataset.type || ! self.full }, draggable: 'li', handle: '.cms-node-grip', animation: 150, forceFallback: true, fallbackOnBody: true, fallbackTolerance: 4, emptyInsertThreshold: 12, ghostClass: 'is-ghost',
                onChoose: ({ item }) => item.setAttribute('x-ignore', ''),
                onUnchoose: ({ item }) => item.removeAttribute('x-ignore'),
                onStart: () => { self.dragging = true; },
                onAdd({ item, to, newIndex }) {
                    if (! item.dataset.type) return;
                    const index = [...to.children].slice(0, [...to.children].indexOf(item)).filter((c) => c.matches('li')).length;
                    item.remove();
                    self.add(item.dataset.type, step(to), index);
                },
                onEnd({ item, from, to, oldDraggableIndex: old, newDraggableIndex: now }) {
                    self.dragging = false;
                    item.remove();
                    from.insertBefore(item, rows(from)[old] ?? null);
                    if (from === to && old === now) return;
                    const { field, step: source, index } = self.find(item.dataset.id);
                    source.fields.splice(index, 1);
                    step(to).fields.splice(now, 0, field);
                    delete self.errors[to.dataset.step];
                    self.tell(field.id);
                },
            });
        },

        /* Uslub */
        same(name) {
            const sort = ({ css, ...o }) => JSON.stringify(Object.entries(o).sort());
            return sort(plain(this.style)) === sort(presets[name]);
        },
        fallback: (key) => ({ accent: '#2a6ac6', background: '#ffffff', text: '#16213f', field: '#ffffff', border: '#8f9dbb' })[key],
        paint() {
            const root = this.$refs.frame.contentDocument?.documentElement;
            if (root) {
                root.dataset.scheme = this.scheme;
                root.style.colorScheme = this.scheme;
            }
        },
        async draw() {
            const mine = ++call, frame = this.$refs.frame;
            if (! frame.src) {
                frame.src = frame.dataset.src;
                await new Promise((done) => frame.addEventListener('load', done, { once: true }));
            } else if (frame.contentDocument?.readyState !== 'complete') {
                await new Promise((done) => frame.addEventListener('load', done, { once: true }));
            }
            const { html, fixed, error } = await this.$wire.preview(plain(this.data()), this.locale);
            if (mine !== call) return;
            this.fixed = Array.isArray(fixed) ? {} : fixed;
            // Kod yozilayotganda xato bo'lsa, oxirgi to'g'ri ko'rinish turadi
            if (error) return void (this.errors.css = error);
            delete this.errors.css;
            const doc = frame.contentDocument, target = doc.getElementById('cms-form-preview'), step = target?.querySelector('.cms-form')?.cmsStep?.() ?? 0;
            if (! target) return;
            const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('.cf-scope');
            target.querySelector('.cf-scope')?.replaceWith(doc.adoptNode(fresh));
            frame.contentWindow.cmsForms?.init(target.querySelector('.cms-form'), step);
            this.paint();
            this.dim = this.style.css ? this.measure(target.querySelector('.cms-form')) : [];
        },
        /* O'z kodi o'zgartirilmaydi, faqat o'qilmaydigan matn aytiladi */
        measure(form) {
            const view = form.ownerDocument.defaultView, pen = Object.assign(document.createElement('canvas'), { width: 1, height: 1 }).getContext('2d', { willReadFrequently: true });
            const rgba = (color) => {
                pen.clearRect(0, 0, 1, 1);
                pen.fillStyle = color;
                pen.fillRect(0, 0, 1, 1);
                return [...pen.getImageData(0, 0, 1, 1).data];
            };
            const light = (c) => [.2126, .7152, .0722].reduce((sum, w, i) => sum + w * ((v) => v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4)(c[i] / 255), 0);
            const out = [];
            for (const [selector, name] of [['.cf-label', '.cf-label'], ['.cf-control>:is(input,textarea,select)', '.cf-control input'], ['.cf-choice', '.cf-choice'], ['.cf-help', '.cf-help'], ['.cf-button:not([hidden])', '.cf-button']]) {
                const el = [...form.querySelectorAll(selector)].find((e) => e.offsetParent);
                if (! el) continue;
                let at = el, back;
                for (; at; at = at.parentElement) {
                    const css = view.getComputedStyle(at);
                    if (css.backgroundImage !== 'none' && ! at.matches('select')) break;
                    back = rgba(css.backgroundColor);
                    if (back[3] === 255) break;
                    back = null;
                }
                if (at && ! back) continue;
                const [x, y] = [light(rgba(view.getComputedStyle(el).color)), light(back ?? (this.scheme === 'dark' ? [17, 17, 17] : [255, 255, 255]))], ratio = (Math.max(x, y) + .05) / (Math.min(x, y) + .05);
                if (ratio < 4.5) out.push(texts.dim.replace(':value', name).replace(':ratio', ratio.toFixed(1)));
            }
            return out;
        },
        insert(code) {
            this.style.css = (this.style.css.trim() ? this.style.css.trimEnd() + '\n\n' : '') + code;
        },

        /* Telegram */
        mark(key) {
            const t = this.settings.telegram;
            t.template += (t.template && ! /\s$/.test(t.template) ? ' ' : '') + `{${key}}`;
        },
        addChat(id) {
            const list = this.settings.telegram.chats.split(/[\s,;]+/).filter(Boolean);
            if (! list.includes(id)) this.settings.telegram.chats = [...list, id].join(', ');
            delete this.errors.chats;
        },
        async telegram(find) {
            this.trying = true;
            this.tried = {};
            try {
                const { error, chats } = await this.$wire.telegram(plain(this.data()), find);
                this.chats = chats ?? this.chats;
                this.tried = error ? { text: error } : find ? {} : { ok: true, text: texts.sent };
            } finally {
                this.trying = false;
            }
        },

        reset() {
            Object.assign(this, { steps: stamp(source.steps), settings: plain(source.settings), style: plain(source.style), errors: {}, picked: null });
        },
        /* Server xatoni maydon kodi yoki "step-0" bilan qaytaradi, ekranda id kerak */
        place(errors) {
            const ids = Object.fromEntries(this.steps.flatMap((s, i) => [[`step-${i}`, s.id], ...s.fields.map((f) => [f.key, f.id])]));
            return Object.fromEntries(Object.entries(errors).map(([k, v]) => [ids[k] ?? k, v]));
        },
        async save() {
            if (this.saving || ! this.dirty) return;
            this.saving = true;
            const sent = plain(this.data());
            try {
                const { errors, state } = await this.$wire.save(sent);
                this.errors = Array.isArray(errors) ? {} : this.place(errors);
                const first = Object.keys(this.errors)[0];
                if (first) {
                    this.tab = tabOf(first);
                    if (first === 'css') this.mode = 'code';
                    if (this.find(first)) this.select(first);
                }
                if (state) {
                    const at = this.current?.field?.key;
                    source = state;
                    this.saved = bare(plain({ ...source, steps: stamp(source.steps) }));
                    // Saqlash paytida yozilgani yo'qolmasin
                    if (bare(plain(this.data())) !== bare(sent)) return;
                    this.reset();
                    this.forget();
                    this.picked = this.steps.flatMap((s) => s.fields).find((f) => f.key === at)?.id ?? null;
                }
            } finally {
                this.saving = false;
            }
        },
    };
}));
