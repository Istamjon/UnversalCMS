/* Forma quruvchi (filament/form-builder.blade.php). Har maydon va bosqich brauzerda o'z id siga ega, saqlashda u tushib qoladi. */
document.addEventListener('alpine:init', () => Alpine.data('cmsFormBuilder', (config) => {
    let next = 0, call = 0, timer, pause, box, past = [], k = 1, drawn = '', moved = false;
    const plain = (v) => JSON.parse(JSON.stringify(v));
    // Kalitlar tartibi farq qilsa ham bir xil uslub bir xil yozilsin
    const tidy = (v) => v && typeof v === 'object' ? Object.fromEntries(Object.entries(v).sort().map(([k, x]) => [k, tidy(x)])) : v;
    const words = (text) => Object.fromEntries(Object.entries(text ?? {}).filter(([, v]) => v?.trim?.()).sort());
    const stamp = (steps) => plain(steps).map((s) => ({ ...s, id: `s${++next}`, fields: s.fields.map((f) => ({ ...f, id: `f${++next}` })) }));
    const bare = (d) => JSON.stringify({
        steps: d.steps.map((s) => ({ title: words(s.title), fields: s.fields.map(({ id, ...f }) => Object.fromEntries(Object.entries({ ...f, label: words(f.label), placeholder: words(f.placeholder), help: words(f.help), link: words(f.link), min: `${f.min ?? ''}`, max: `${f.max ?? ''}`, options: f.options.map((o) => ({ key: o.key, label: words(o.label) })) }).sort())) })),
        settings: Object.fromEntries(Object.entries(d.settings).map(([k, v]) => [k, k !== 'telegram' && v && typeof v === 'object' ? words(v) : v]).sort()),
        style: tidy(d.style),
    });
    const pen = Object.assign(document.createElement('canvas'), { width: 1, height: 1 }).getContext('2d', { willReadFrequently: true });
    const rgba = (color) => {
        pen.clearRect(0, 0, 1, 1);
        pen.fillStyle = '#000';
        pen.fillStyle = color;
        pen.fillRect(0, 0, 1, 1);
        return [...pen.getImageData(0, 0, 1, 1).data];
    };
    const where = { label: '.cf-label', input: '.cf-control>:is(input,textarea,select)', choice: '.cf-choice', help: '.cf-help', note: '.cf-note', field: '.cf-field', progress: '.cf-progress', title: '.cf-title', button: '.cf-button:not(.cf-back)', back: '.cf-back', status: '.cf-status' };
    const home = window.innerWidth > 640 ? 'desktop' : 'phone';
    const { types, limits, texts, presets, blanks, hooks, parts } = config;
    const route = ['redirect', 'recipients', 'token', 'chats'], tabOf = (key) => route.includes(key) ? 'settings' : 'form';
    let source = { steps: config.steps, settings: config.settings, style: config.style };

    return {
        types, limits, texts, presets, hooks, parts,
        dim: [], chats: [], trying: false, tried: {},
        steps: stamp(source.steps), settings: plain(source.settings), style: plain(source.style),
        tab: 'form', picked: null, part: 'form', side: 'style', only: true, when: 'base', shown: 0, errors: {}, said: '', adding: false, wideView: false, live: false, drag: null, pen: null, marks: {}, seen: {}, saving: false, saved: '',
        at: 0, top: 0,
        drop: null, screen: home, scheme: 'light', locale: config.main, fixed: {},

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
                if (this.tab !== 'form' || this.drag) return;
                clearTimeout(timer);
                timer = setTimeout(() => this.draw(), 90);
            });
            this.sizes = new ResizeObserver(() => this.fit());
            this.sizes.observe(this.$refs.scroll);
            this.$watch('screen', () => this.fit());
            this.$watch('tab', () => this.pen = null);
            Alpine.effect(() => {
                this.picked, this.part, this.only, this.when, this.live, this.shown;
                this.$nextTick(() => this.trace());
            });
            this.$watch('scheme', () => {
                this.paint();
                this.trace();
            });
            this.$watch('force', () => this.draw());
        },
        destroy() {
            clearTimeout(timer);
            clearTimeout(pause);
            this.sizes.disconnect();
            this.inner?.disconnect();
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
            if (/^[sf]\d+$/.test(this.picked) && ! this.current) this.picked = null;
            this.shown = Math.min(this.shown, this.steps.length - 1);
            this.said = by < 0 ? texts.undone : texts.redone;
        },
        /* Matn maydonida brauzerning o'z qaytarishi ishlaydi */
        keys(e) {
            if ((e.ctrlKey || e.metaKey) && ! e.altKey && e.key.toLowerCase() === 's' && ! e.target.closest?.('[role=dialog]')) {
                e.preventDefault();
                return void this.save();
            }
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
        get target() {
            return this.current?.field && this.only ? `${this.current.field.key}/${this.part}` : this.part;
        },
        /* Holat: sichqonchasiz ham ko'rinib turadi */
        get force() {
            return this.picked && ['hover', 'focus'].includes(this.when) ? `${this.target}|${this.when}` : '';
        },
        get heading() {
            const at = this.current;
            return ! this.picked ? texts.look : at?.field ? types[at.field.type] : at ? this.stepName(at.index) : parts[this.part].text;
        },
        get sides() {
            if (! this.picked) return [];
            return this.picked === 'form' ? ['style', 'code'] : this.current || ['button', 'status'].includes(this.picked) ? ['text', 'style'] : [];
        },
        /* Tanlangan maydonda bor elementlar */
        get choices() {
            return this.current?.field ? this.partsOf(this.current.field.type) : [];
        },
        get elements() {
            const many = this.steps.length > 1;
            return Object.keys(parts).filter((k) => many || ! ['progress', 'title', 'back'].includes(k));
        },
        partsOf: (type) => type === 'note' ? ['note'] : ['radio', 'checks'].includes(type) ? ['label', 'choice', 'help', 'field'] : type === 'consent' ? ['choice', 'help', 'field'] : ['label', 'input', 'help', 'field'],
        say: (text) => text[config.main]?.trim() || Object.values(text).find((v) => v?.trim()) || '',
        stepName(i) {
            return texts.step.replace(':value', i + 1);
        },
        isChoice: (field) => ['select', 'radio', 'checks'].includes(field.type),
        bad(tab) {
            return Object.keys(this.errors).some((key) => tabOf(key) === tab);
        },

        /* Tanlash */
        select(id, part = null, focus = true) {
            const field = this.find(id), step = this.steps.findIndex((s) => s.id === id), same = this.picked === id, was = this.part;
            this.picked = id;
            this.adding = false;
            const list = field ? this.partsOf(field.field.type) : null;
            this.part = part ?? (field ? (same && list.includes(was) ? was : list.includes('input') ? 'input' : list[0]) : step >= 0 ? 'title' : id);
            if (field) this.show(field.s);
            else if (step >= 0) this.show(step);
            if (this.part !== was || ! same) this.pickWhen('base');
            if (! this.sides.includes(this.side)) this.side = this.sides[0] ?? 'style';
            this.$nextTick(() => {
                if (! same) this.$refs.side.scrollTop = 0;
                if (focus) box.querySelector('.cms-vb-right [data-focus]')?.focus({ preventScroll: true });
                this.reveal();
            });
        },
        close() {
            const id = this.picked;
            this.picked = null;
            this.pickWhen('base');
            this.$nextTick(() => box.querySelector(`[data-id="${id}"] .cms-fb-field`)?.focus({ preventScroll: true }));
        },
        pickPart(name) {
            this.part = name;
            if (! parts[name].states.includes(this.when)) this.pickWhen('base');
        },
        /* Telefon va qorong'i holat tanlansa, ko'rinish ham o'shanga o'tadi */
        pickWhen(when) {
            if (when === this.when) return;
            if (when === 'phone') this.screen = 'phone';
            else if (this.when === 'phone') this.screen = home;
            if (when === 'dark') this.scheme = 'dark';
            else if (this.when === 'dark') this.scheme = 'light';
            this.when = when;
        },
        show(i) {
            if (this.shown === i) return;
            this.shown = i;
            this.form()?.cmsGo?.(i, false);
            this.hollow();
        },

        /* Element uslubi: style.parts[element][holat][xossa] */
        get look() {
            return this.style.parts[this.target] ?? {};
        },
        get(prop) {
            return this.look[this.when]?.[prop] ?? '';
        },
        has(prop) {
            return this.get(prop) !== '';
        },
        set(prop, value) {
            const look = { ...this.look }, state = { ...look[this.when] };
            value === '' ? delete state[prop] : state[prop] = value;
            Object.keys(state).length ? look[this.when] = state : delete look[this.when];
            this.put(this.target, look);
        },
        put(target, look) {
            const all = { ...this.style.parts };
            Object.keys(look).length ? all[target] = look : delete all[target];
            this.style.parts = all;
        },
        wipe() {
            this.put(this.target, {});
            delete this.errors[`part:${this.target}`];
        },
        get codes() {
            const self = this;
            return new Proxy({}, {
                get: (_, name) => typeof name === 'string' ? self.style.parts[name]?.css ?? '' : undefined,
                set(_, name, css) {
                    if ((self.style.parts[name]?.css ?? '') === css) return true;
                    const { css: old, ...look } = self.style.parts[name] ?? {};
                    self.put(name, css.trim() ? { ...look, css } : look);
                    return true;
                },
            });
        },
        /* <input type=color> faqat #rrggbb ni tushunadi */
        solid: (c) => /^#[0-9a-f]{3}$/i.test(c) ? '#' + [...c.slice(1)].map((x) => x + x).join('') : /^#[0-9a-f]{6}/i.test(c) ? c.slice(0, 7) : '#ffffff',
        paintText(prop, input) {
            const v = input.value.trim().toLowerCase(), hex = /^[0-9a-f]{3}([0-9a-f]{3}([0-9a-f]{2})?)?$/.test(v) ? `#${v}` : v;
            if (hex === '' || /^(#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})|transparent)$/.test(hex)) this.set(prop, hex);
            input.value = this.get(prop);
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
            step ??= this.steps[this.shown];
            step.fields.splice(index ?? step.fields.length, 0, field);
            delete this.errors[step.id];
            this.tell(field.id);
            this.side = 'text';
            this.select(field.id, null, false);
        },
        copy(id) {
            const { field, step, index } = this.find(id), twin = { ...plain(field), id: `f${++next}`, key: this.freeKey(field.type) };
            step.fields.splice(index + 1, 0, twin);
            this.select(twin.id);
            const style = Object.fromEntries(Object.entries(this.style.parts).filter(([k]) => k.startsWith(`${field.key}/`)).map(([k, v]) => [twin.key + k.slice(field.key.length), plain(v)]));
            this.style.parts = { ...this.style.parts, ...style };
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
            this.show(this.find(id).s);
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
            this.shown = Math.max(0, Math.min(this.shown, this.steps.length - 1, i > 0 && this.shown >= i ? this.shown - 1 : this.shown));
            if (near) i > 0 ? near.fields.push(...step.fields) : near.fields.unshift(...step.fields);
            this.picked = null;
        },

        /* Ro'yxatda surish: elementni joyiga qaytaramiz, ro'yxatni Alpine o'zi chizadi */
        sortable(el) {
            const self = this, rows = (list) => [...list.children].filter((c) => c.matches('li'));
            const step = (list) => self.steps.find((s) => s.id === list.dataset.step);
            Sortable.create(el, {
                group: 'cms-form', draggable: 'li', handle: '.cms-node-grip', animation: 150, forceFallback: true, fallbackOnBody: true, fallbackTolerance: 4, emptyInsertThreshold: 12, ghostClass: 'is-ghost',
                onChoose: ({ item }) => item.setAttribute('x-ignore', ''),
                onUnchoose: ({ item }) => item.removeAttribute('x-ignore'),
                onEnd({ item, from, to, oldDraggableIndex: old, newDraggableIndex: now }) {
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
            const sort = ({ css, parts: _, ...o }) => JSON.stringify(Object.entries(o).sort());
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
        form() {
            return this.$refs.frame.contentDocument?.querySelector('#cms-form-preview .cms-form');
        },
        async draw() {
            const mine = ++call, frame = this.$refs.frame;
            if (! frame.src) {
                frame.src = frame.dataset.src;
                await new Promise((done) => frame.addEventListener('load', done, { once: true }));
                this.ready();
            } else if (frame.contentDocument?.readyState !== 'complete') {
                await new Promise((done) => frame.addEventListener('load', done, { once: true }));
            }
            if (mine !== call) return;
            const { html, fixed, error, errors } = await this.$wire.preview(plain(this.data()), this.locale, this.force);
            if (mine !== call) return;
            this.fixed = Array.isArray(fixed) ? {} : fixed;
            const bad = { ...errors, ...(error ? { css: error } : {}) }, rest = Object.entries(plain(this.errors)).filter(([k]) => k !== 'css' && ! k.startsWith('part:')), body = JSON.stringify([this.steps, this.settings, this.locale]);
            this.errors = { ...Object.fromEntries(rest), ...bad };
            // Kod yozilayotganda xato bo'lsa, oxirgi to'g'ri ko'rinish turadi
            if (Object.keys(bad).length && body === drawn) return;
            drawn = body;
            const doc = frame.contentDocument, target = doc.getElementById('cms-form-preview');
            if (! target) return;
            const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('.cf-scope');
            target.querySelector('.cf-scope')?.replaceWith(doc.adoptNode(fresh));
            frame.contentWindow.cmsForms?.init(this.form(), this.shown);
            this.hollow();
            this.paint();
            this.fit();
            this.reveal();
        },
        ready() {
            const frame = this.$refs.frame, style = frame.contentDocument.createElement('style');
            style.textContent = `html,body{overflow:hidden!important}.cf-grid:not(:has(>*))::before{content:${JSON.stringify(texts.hollow)};grid-column:1/-1;display:grid;place-items:center;min-height:96px;padding:12px;border:2px dashed #8f9dbb;border-radius:10px;text-align:center;opacity:.75}.cms-form *{transition:none!important}`;
            frame.contentDocument.head.append(style);
            this.inner = new frame.contentWindow.ResizeObserver(() => this.fit());
            this.inner.observe(frame.contentDocument.getElementById('cms-form-preview'));
        },
        /* Forma keng chiziladi va ustunga sig'guncha kichraytiriladi */
        fit() {
            const { scroll, stage, frame } = this.$refs, room = scroll.clientWidth - 2;
            if (room <= 0) return;
            const wide = this.screen === 'phone' ? 390 : Math.max(680, Math.min(room, 960));
            k = Math.min(1, room / wide);
            const tall = Math.ceil(frame.contentDocument?.getElementById('cms-form-preview')?.offsetHeight ?? 400);
            Object.assign(frame.style, { width: `${wide}px`, height: `${Math.max(tall, 120)}px`, transform: `scale(${k})` });
            Object.assign(stage.style, { width: `${wide * k}px`, height: `${Math.max(tall, 120) * k}px` });
            this.trace();
        },
        /* Rahmat xabari tanlansa, u yuborilgandagidek ko'rinadi */
        hollow() {
            const form = this.form();
            if (! form || this.live) return;
            const done = this.picked === 'status' || this.part === 'status' && !! this.picked, status = form.querySelector('.cf-status');
            form.querySelector('.cf-body').hidden = done;
            status.textContent = done ? this.settings.success[this.locale]?.trim() || this.say(this.settings.success) || form.dataset.preview : '';
            status.className = done ? 'cf-status is-done' : 'cf-status';
        },

        /* Forma ustidagi belgilar. Hamma bosish shu qatlamda, forma o'zi javob bermaydi */
        node(id, part) {
            const form = this.form(), at = this.find(id);
            if (! form) return null;
            if (at) {
                const field = form.querySelector(`[data-field="${CSS.escape(at.field.key)}"]`);
                return part === 'field' || part === 'note' ? field : field?.querySelector(where[part]);
            }
            if (part === 'form') return form;
            return [...form.querySelectorAll(where[part])].find((e) => e.offsetParent) ?? null;
        },
        rect(el, gap = 0) {
            if (! el) return null;
            const r = el.getBoundingClientRect();
            return r.width ? { left: `${r.left * k - gap}px`, top: `${r.top * k - gap}px`, width: `${r.width * k + gap * 2}px`, height: `${r.height * k + gap * 2}px` } : null;
        },
        trace() {
            const form = this.form();
            if (! form) return;
            this.hollow();
            const field = this.current?.field ? this.node(this.picked, 'field') : null, el = this.picked ? this.node(this.picked, this.part) : null, box = this.rect(field, 4);
            const top = box ? parseFloat(box.top) : 0;
            this.marks = { ...this.marks, field: box, part: el === field ? null : this.rect(el, this.part === 'form' ? -1 : 2), tools: box && { left: `${Math.max(0, parseFloat(box.left) + parseFloat(box.width) - 178)}px`, top: `${top > 40 ? top - 38 : top + parseFloat(box.height) + 4}px` } };
            this.seen = el ? this.read(el) : {};
            this.dim = el && this.part !== 'form' ? this.measure(form) : [];
        },
        reveal() {
            this.trace();
            const mark = this.marks.field ?? this.marks.part, scroll = this.$refs.scroll;
            if (! mark || this.part === 'form') return;
            const top = parseFloat(mark.top), low = top + parseFloat(mark.height), sheet = this.$refs.side;
            let room = scroll.clientHeight;
            // Telefonda sozlamalar pastdan ochiladi: tanlangan joy uning ustida ko'rinib tursin
            if (getComputedStyle(sheet).position === 'fixed') {
                if (! box.classList.contains('is-full')) window.scrollBy(0, scroll.getBoundingClientRect().top - 120);
                room = Math.max(120, Math.min(room, sheet.getBoundingClientRect().top - scroll.getBoundingClientRect().top));
            }
            if (top < scroll.scrollTop + 44 || low - top > room - 48) scroll.scrollTop = Math.max(0, top - 48);
            else if (low > scroll.scrollTop + room) scroll.scrollTop = low - room + 12;
        },
        /* Hozirgi qiymatlar: bo'sh maydonda namuna bo'lib turadi */
        read(el) {
            const css = el.ownerDocument.defaultView.getComputedStyle(el), n = (v) => Math.round(parseFloat(v) * 2) / 2 || 0, hex = (c) => {
                const [r, g, b, a] = rgba(c);
                return a ? '#' + [r, g, b, ...(a < 255 ? [a] : [])].map((v) => v.toString(16).padStart(2, '0')).join('') : '';
            };
            return { color: hex(css.color), hint: hex(el.ownerDocument.defaultView.getComputedStyle(el, '::placeholder').color), accent: hex(css.getPropertyValue('--cf-accent').trim() || 'transparent'), background: hex(css.backgroundColor), edge: hex(css.borderTopColor), size: n(css.fontSize), spacing: n(css.letterSpacing), border: n(css.borderTopWidth), radius: n(css.borderTopLeftRadius), height: n(css.minHeight), 'pad-y': n(css.paddingTop), 'pad-x': n(css.paddingLeft), top: n(css.marginTop), bottom: n(css.marginBottom), width: Math.round(el.offsetWidth) };
        },
        spot(e) {
            const r = this.$refs.over.getBoundingClientRect();
            return [(e.clientX - r.left) / k, (e.clientY - r.top) / k];
        },
        /* Nuqtadagi element: [id, element] */
        what(e) {
            const el = this.$refs.frame.contentDocument?.elementFromPoint(...this.spot(e));
            if (! el?.closest('.cms-form')) return ['form', 'form'];
            for (const [css, id] of [['.cf-status', 'status'], ['.cf-progress', 'progress'], ['.cf-back', 'back'], ['.cf-button', 'button']]) if (el.closest(css)) return [id, id];
            if (el.closest('.cf-title')) return [this.steps[this.shown].id, 'title'];
            const field = el.closest('[data-field]'), at = field && this.steps.flatMap((s) => s.fields).find((f) => f.key === field.dataset.field);
            if (! at) return ['form', 'form'];
            return [at.id, this.partsOf(at.type).find((p) => p !== 'field' && (p === 'note' || el.closest(where[p]))) ?? 'field'];
        },
        peek(e) {
            if (this.drag || e.pointerType === 'touch') return;
            const [id, part] = this.what(e);
            this.marks.hover = id === 'form' ? null : this.rect(this.node(id, part), 2);
        },
        press(e) {
            if (e.button || this.pen) return;
            const [id, part] = this.what(e), at = this.find(id);
            if (e.pointerType === 'touch') return void e.currentTarget.addEventListener('click', () => this.select(id, part, false), { once: true });
            e.preventDefault();
            this.select(id, part, false);
            if (at) this.lift(e, { id, text: this.say(at.field.label) });
        },

        /* Surish: maydon turi yoki tayyor maydon jonli formaga tushadi */
        lift(e, what) {
            if (e.button || what.type && (this.full || e.pointerType === 'touch')) return;
            const [x0, y0] = [e.clientX, e.clientY], stop = new AbortController(), scroll = this.$refs.scroll;
            let hold, roll;
            moved = false;
            const end = (drop) => {
                stop.abort();
                clearTimeout(hold);
                clearInterval(roll);
                const at = this.drop;
                this.drag = this.drop = null;
                this.marks.drop = null;
                if (drop && at) this.land(what, at);
            };
            window.addEventListener('pointermove', (m) => {
                if (! this.drag && Math.hypot(m.clientX - x0, m.clientY - y0) < 6) return;
                moved = true;
                this.marks.hover = null;
                this.drag = { x: m.clientX + 12, y: m.clientY + 10, text: what.text || '...' };
                this.aim(m, what);
                const r = scroll.getBoundingClientRect(), by = m.clientY < r.top + 40 ? -10 : m.clientY > r.bottom - 40 ? 10 : 0;
                clearInterval(roll);
                if (by && this.drop) roll = setInterval(() => { scroll.scrollTop += by; this.aim(m, what); }, 16);
                // Bosqich ustida bir oz turilsa, o'sha bosqich ochiladi
                const tab = document.elementFromPoint(m.clientX, m.clientY)?.closest?.('[data-tab]')?.dataset.tab;
                if (tab === undefined) hold = clearTimeout(hold);
                else if (+ tab !== this.shown) hold ??= setTimeout(() => { hold = null; this.show(+ tab); }, 350);
            }, { signal: stop.signal });
            window.addEventListener('pointerup', () => end(true), { signal: stop.signal });
            window.addEventListener('pointercancel', () => end(false), { signal: stop.signal });
            window.addEventListener('keydown', (key) => key.key === 'Escape' && end(false), { signal: stop.signal });
        },
        aim(e, what) {
            const r = this.$refs.scroll.getBoundingClientRect();
            this.drop = this.marks.drop = null;
            if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) return;
            const [x, y] = this.spot(e), step = this.steps[this.shown], line = (b, side) => side === 'left' || side === 'right'
                ? { left: `${(side === 'left' ? b.left - 9 : b.right + 6) * k}px`, top: `${b.top * k}px`, width: '4px', height: `${b.height * k}px` }
                : { left: `${b.left * k}px`, top: `${(side === 'top' ? b.top - 10 : b.bottom + 6) * k}px`, width: `${b.width * k}px`, height: '4px' };
            const rows = step.fields.map((f, i) => ({ i, f, b: this.node(f.id, 'field')?.getBoundingClientRect() })).filter((v) => v.b);
            if (! rows.length) {
                const b = this.form()?.querySelectorAll('.cf-grid')[this.shown]?.getBoundingClientRect();
                this.drop = { step, index: 0 };
                this.marks.drop = b ? line(b, 'top') : null;
                return;
            }
            const far = ({ b }) => Math.max(b.top - y, 0, y - b.bottom) * 3 + Math.max(b.left - x, 0, x - b.right);
            const near = rows.reduce((a, b) => far(b) < far(a) ? b : a), alone = ! rows.some((v) => v !== near && Math.abs(v.b.top - near.b.top) < 8), { b } = near;
            const after = alone ? y > (b.top + b.bottom) / 2 : y > b.bottom + 8 || y >= b.top - 8 && x > (b.left + b.right) / 2;
            this.drop = { step, index: near.i + (after ? 1 : 0) };
            this.marks.drop = line(b, alone ? (after ? 'bottom' : 'top') : after ? 'right' : 'left');
        },
        land(what, { step, index }) {
            if (what.type) return this.add(what.type, step, index);
            const from = this.find(what.id);
            if (from.step === step && (index === from.index || index === from.index + 1)) return;
            const to = from.step === step && index > from.index ? index - 1 : index;
            from.step.fields.splice(from.index, 1);
            step.fields.splice(to, 0, from.field);
            delete this.errors[step.id];
            this.tell(what.id);
            this.select(what.id, this.part, false);
        },
        /* Surib bo'lgach keladigan click maydonni ikki marta qo'shmasin */
        tapAdd(type) {
            if (moved) return void (moved = false);
            this.add(type);
        },

        /* Ikki marta bosib matnni joyida yozish */
        write(e) {
            const [id, part] = this.what(e), at = this.find(id)?.field, step = this.steps.find((s) => s.id === id);
            const text = part === 'button' ? this.settings.button : part === 'title' && step ? step.title : at && (part === 'label' || at.type === 'consent' && part === 'choice') ? at.label : null, el = text && this.node(id, part);
            if (! el) return;
            const r = el.getBoundingClientRect(), css = el.ownerDocument.defaultView.getComputedStyle(el);
            this.pen = { into: text, text: text[this.locale] ?? '', max: part === 'button' ? 60 : part === 'title' ? 120 : 300, style: { left: `${r.left * k - 6}px`, top: `${r.top * k - 5}px`, width: `${Math.max(r.width * k + 12, 180)}px`, height: `${Math.max(r.height * k + 10, 34)}px`, fontSize: `${Math.max(14, parseFloat(css.fontSize) * k)}px`, fontWeight: css.fontWeight } };
        },
        written(keep) {
            const pen = this.pen;
            this.pen = null;
            if (! pen || ! keep) return;
            pen.into[this.locale] = pen.text;
            const at = this.current?.field;
            if (at) delete this.errors[at.id];
        },
        /* Sinab ko'rish: formani odamdek to'ldirish */
        attempt(on) {
            if (this.live === on) return;
            this.live = on;
            this.picked = null;
            this.pickWhen('base');
            if (on) return void this.$nextTick(() => this.trace());
            this.shown = Math.min(this.form()?.cmsStep?.() ?? 0, this.steps.length - 1);
            drawn = '';
            this.draw();
        },
        /* O'z kodi o'zgartirilmaydi, faqat o'qilmaydigan matn aytiladi */
        measure(form) {
            const view = form.ownerDocument.defaultView;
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
                    if (first === 'css') {
                        this.select('form');
                        this.side = 'code';
                    } else if (first.startsWith('part:')) {
                        const [key, part] = first.slice(5).split('/'), at = part && this.steps.flatMap((s) => s.fields).find((f) => f.key === key);
                        this.only = !! part;
                        this.select(at ? at.id : ['form', 'button', 'back', 'progress', 'status'].includes(key) ? key : 'all', part ?? key);
                        this.side = 'style';
                    } else if (this.find(first)) {
                        this.side = 'text';
                        this.select(first);
                    } else if (this.steps.some((s) => s.id === first)) this.show(this.steps.findIndex((s) => s.id === first));
                }
                if (state) {
                    const at = this.current?.field?.key, kept = /^[sf]\d+$/.test(this.picked) ? null : this.picked, part = this.part;
                    source = state;
                    this.saved = bare(plain({ ...source, steps: stamp(source.steps) }));
                    // Saqlash paytida yozilgani yo'qolmasin
                    if (bare(plain(this.data())) !== bare(sent)) return;
                    this.reset();
                    this.forget();
                    this.picked = this.steps.flatMap((s) => s.fields).find((f) => f.key === at)?.id ?? kept;
                    this.part = part;
                }
            } finally {
                this.saving = false;
            }
        },
    };
}));
