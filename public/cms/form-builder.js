/* Forma quruvchi (filament/form-builder.blade.php). Har maydon va bosqich brauzerda o'z id siga ega, saqlashda u tushib qoladi. */
document.addEventListener('alpine:init', () => Alpine.data('cmsFormBuilder', (config) => {
    let next = 0, call = 0, timer, box;
    const plain = (v) => JSON.parse(JSON.stringify(v));
    const words = (text) => Object.fromEntries(Object.entries(text ?? {}).filter(([, v]) => v?.trim?.()).sort());
    const stamp = (steps) => plain(steps).map((s) => ({ ...s, id: `s${++next}`, fields: s.fields.map((f) => ({ ...f, id: `f${++next}` })) }));
    const bare = (d) => JSON.stringify({
        steps: d.steps.map((s) => ({ title: words(s.title), fields: s.fields.map(({ id, ...f }) => Object.fromEntries(Object.entries({ ...f, label: words(f.label), placeholder: words(f.placeholder), help: words(f.help), link: words(f.link), min: `${f.min ?? ''}`, max: `${f.max ?? ''}`, options: f.options.map((o) => ({ key: o.key, label: words(o.label) })) }).sort())) })),
        settings: Object.fromEntries(Object.entries(d.settings).map(([k, v]) => [k, v && typeof v === 'object' ? words(v) : v]).sort()),
        style: Object.fromEntries(Object.entries(d.style).sort()),
    });
    const { types, limits, texts, presets, blanks } = config;
    let source = { steps: config.steps, settings: config.settings, style: config.style };

    return {
        types, limits, texts, presets,
        steps: stamp(source.steps), settings: plain(source.settings), style: plain(source.style),
        tab: 'fields', picked: null, errors: {}, said: '', dragging: false, saving: false, saved: '',
        screen: 'desktop', scheme: 'light', locale: config.main, fixed: {},

        init() {
            box = this.$root;
            this.saved = bare(plain(this.data()));
            this.leave = (e) => this.dirty && e.preventDefault();
            window.addEventListener('beforeunload', this.leave);
            Alpine.effect(() => {
                // Ro'yxat to'liq o'qiladi, shunda har qanday o'zgarish ko'rinishni yangilaydi
                JSON.stringify(this.data()), this.locale;
                if (this.tab !== 'style') return;
                clearTimeout(timer);
                timer = setTimeout(() => this.draw(), 180);
            });
            this.$watch('scheme', () => this.paint());
        },
        destroy() {
            clearTimeout(timer);
            window.removeEventListener('beforeunload', this.leave);
        },
        data() {
            return { steps: this.steps, settings: this.settings, style: this.style };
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
        say: (text) => text[config.main]?.trim() || Object.values(text).find((v) => v?.trim()) || '',
        stepName(i) {
            return texts.step.replace(':value', i + 1);
        },
        isChoice: (field) => ['select', 'radio', 'checks'].includes(field.type),
        bad(tab) {
            const keys = Object.keys(this.errors), settings = keys.filter((k) => ['redirect', 'recipients'].includes(k)).length;
            return { fields: keys.length > settings, settings: settings > 0, style: false }[tab];
        },

        /* Tanlash */
        select(id) {
            this.picked = id;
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
        /* Yangi maydon tanlangan maydondan keyin yoki oxirgi bosqich oxiriga tushadi */
        add(type, step = null, index = null) {
            if (this.full) return;
            const field = this.make(type);
            step ??= this.steps[this.steps.length - 1];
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
            const sort = (o) => JSON.stringify(Object.entries(o).sort());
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
            const { html, fixed } = await this.$wire.preview(plain(this.data()), this.locale);
            if (mine !== call) return;
            this.fixed = Array.isArray(fixed) ? {} : fixed;
            const doc = frame.contentDocument, target = doc.getElementById('cms-form-preview'), step = target?.querySelector('.cms-form')?.cmsStep?.() ?? 0;
            if (! target) return;
            const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('.cms-form');
            target.querySelector('.cms-form')?.replaceWith(doc.adoptNode(fresh));
            frame.contentWindow.cmsForms?.init(target.querySelector('.cms-form'), step);
            this.paint();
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
            try {
                const { errors, state } = await this.$wire.save(plain(this.data()));
                this.errors = Array.isArray(errors) ? {} : this.place(errors);
                const first = Object.keys(this.errors)[0];
                if (first) {
                    this.tab = ['redirect', 'recipients'].includes(first) ? 'settings' : 'fields';
                    if (this.find(first)) this.select(first);
                }
                if (state) {
                    const at = this.current?.field?.key;
                    source = state;
                    this.reset();
                    this.saved = bare(plain(this.data()));
                    this.picked = this.steps.flatMap((s) => s.fields).find((f) => f.key === at)?.id ?? null;
                }
            } finally {
                this.saving = false;
            }
        },
    };
}));
