/* Majburiy maydon xabari brauzer tilida emas, panel tilida chiqsin: tekshiruvni server qiladi. */
document.addEventListener('focusin', (e) => e.target.form && (e.target.form.noValidate = true));

/* Yozuvlar o'zbekcha, boshqa tildagi tarjimasi sahifada keladi: PanelDefaults::scriptTexts(). */
const cmsText = (text, value = '') => (window.cmsLang?.[text] ?? text).replace(':value', value);

/* Fayl yuklash oynasining yozuvlari: kutubxonada o'zbekcha tarjima yo'q, boshqa tillar bor. */
document.addEventListener('FilePond:init', (e) => document.documentElement.lang === 'uz' && e.detail.pond.setOptions({
    labelFileLoading: 'Ochilmoqda', labelFileLoadError: 'Ochib bo\'lmadi', labelFileProcessing: 'Yuklanmoqda', labelFileProcessingComplete: 'Tayyor',
    labelFileProcessingAborted: 'To\'xtatildi', labelFileProcessingError: 'Yuklab bo\'lmadi', labelTapToCancel: 'bekor qilish', labelTapToRetry: 'qayta urinish', labelTapToUndo: 'olib tashlash',
    labelButtonRemoveItem: 'Olib tashlash', labelButtonAbortItemLoad: 'To\'xtatish', labelButtonAbortItemProcessing: 'To\'xtatish', labelButtonUndoItemProcessing: 'Olib tashlash',
    labelButtonRetryItemLoad: 'Qayta urinish', labelButtonRetryItemProcessing: 'Qayta urinish', labelButtonProcessItem: 'Yuklash',
    labelFileSizeBytes: 'B', labelMaxFileSizeExceeded: 'Fayl juda katta', labelMaxFileSize: 'Ko\'pi bilan {filesize}',
    labelFileTypeNotAllowed: 'Bu fayl turi qabul qilinmaydi', fileValidateTypeLabelExpectedTypes: 'Mumkin turlar pastda yozilgan',
}));

/* Ochiq sahifa yig'ilgan bo'lim ichida bo'lsa, o'sha bo'lim ochiladi. */
document.addEventListener('alpine:initialized', () => {
    const label = document.querySelector('.fi-sidebar-group.fi-active.fi-collapsible')?.dataset.groupLabel;
    const sidebar = window.Alpine.store('sidebar');
    if (label && sidebar?.groupIsCollapsed(label)) sidebar.toggleCollapsedGroup(label);
    setTimeout(() => {
        document.querySelector('.fi-sidebar-item.fi-active')?.scrollIntoView({ block: 'nearest' });
        // Telefonda ochiq bo'lim qatorning ko'rinmay qolgan qismida bo'lishi mumkin
        document.querySelectorAll('.fi-tabs').forEach((row) => {
            const tab = row.querySelector('.fi-tabs-item.fi-active');
            if (tab && row.scrollWidth > row.clientWidth) row.scrollLeft += tab.getBoundingClientRect().right - row.getBoundingClientRect().right + 48;
        });
    }, 250);
});

/* Matn muharriri qo'shimchalari: HTML kodi, to'liq ekran va bo'sh satrga blok qo'yish. */
(() => {
    const root = (el) => el.closest('.fi-fo-rich-editor .fi-async-component-content');
    const tiptap = (box) => box?.querySelector('.ProseMirror')?.editor;
    const press = (box, tool, on) => box.querySelector(`[data-rich-editor-tool=${tool}]`)?.classList.toggle('fi-active', on);

    window.cmsEditor = {
        /* Kursor turgan joydan keyin blok qo'yadi: matn shu yerda ikkiga bo'linadi. */
        insert(el, block) {
            const box = root(el), editor = tiptap(box), item = box?.closest('[x-sortable-item]')?.getAttribute('x-sortable-item');
            if (!editor || !item) return;
            const { $from } = editor.state.selection, key = box.dataset.richEditorKey;
            const empty = $from.depth === 1 && $from.parent.type.name === 'paragraph' && !$from.parent.content.size;
            if (box.classList.contains('cms-full')) this.fullscreen(el);
            Livewire.find(box.closest('[wire\\:id]').getAttribute('wire:id'))
                .mountAction('split', { item, index: $from.index(0) + (empty ? 0 : 1), block }, { schemaComponent: key.slice(0, key.indexOf(`.${item}.`)) });
        },
        /* Oyna darhol ochiladi, aks holda brauzer uni to'sib qo'yadi. Manzil nusxa olingach beriladi. */
        async preview($wire, url) {
            const tab = window.open('', '_blank');
            try {
                const { saved } = await $wire.autosave();
                if (!saved) throw 0;
                tab ? (tab.location = url) : (location.href = url);
            } catch {
                tab?.close();
                new FilamentNotification().title(cmsText('Ko\'rib chiqish ochilmadi')).body(cmsText('Qayta urinib ko\'ring.')).danger().send();
            }
        },
        source(el) {
            const box = root(el), editor = tiptap(box);
            if (!editor) return;
            let area = box.querySelector('.cms-source');
            const on = !box.classList.contains('cms-is-source');
            if (on) {
                if (!area) {
                    area = document.createElement('textarea');
                    area.className = 'cms-source';
                    area.spellcheck = false;
                    area.setAttribute('aria-label', cmsText('HTML kodi'));
                    // Har o'zgarish darhol muharrirga o'tadi: HTML rejimida turib saqlash ham ishlaydi.
                    area.addEventListener('input', () => editor.commands.setContent(area.value, { emitUpdate: true }));
                    box.querySelector('.fi-fo-rich-editor-main').after(area);
                }
                area.value = editor.getHTML().replaceAll(' style="text-align: start;"', '').replace(/(<\/(?:p|h[1-6]|ul|ol|li|blockquote|table|tr|pre)>|<(?:ul|ol|table|tbody|tr|blockquote)>)(?=<)/g, '$1\n');
            }
            box.classList.toggle('cms-is-source', on);
            press(box, 'source', on);
            on ? area.focus() : editor.commands.focus();
        },
        fullscreen(el) {
            const box = root(el), on = !box.classList.contains('cms-full');
            box.classList.toggle('cms-full', on);
            document.documentElement.classList.toggle('cms-has-full', on);
            press(box, 'fullscreen', on);
            tiptap(box)?.commands.focus();
        },
    };

    /* Rang, havola yoki rasm oynasi yopilgach yozishda davom etiladi: fokus tugmada emas, matnda bo'ladi. */
    window.addEventListener('run-rich-editor-commands', () => {
        for (const wait of [350, 800]) setTimeout(() => {
            const tool = document.activeElement?.closest?.('[data-rich-editor-tool]');
            if (tool && !document.querySelector('.fi-modal-open')) tiptap(root(tool))?.commands.focus();
        }, wait);
    });

    document.addEventListener('keydown', (e) => {
        const box = e.key === 'Escape' && document.querySelector('.fi-async-component-content.cms-full');
        if (box && !document.querySelector('.fi-modal-open')) cmsEditor.fullscreen(box.firstElementChild);
    });

    /* Yozish paytida: so'zlar soni, SEO bahosi va har 30 soniyada zaxira nusxa. */
    document.addEventListener('alpine:init', () => Alpine.data('cmsDraft', () => ({
        words: 0, left: null, saved: null, failed: false, busy: false,

        init() {
            const form = this.$root.closest('form');
            this.count();
            this.edited = (e) => {
                if (e.target.closest?.('.fi-modal')) return;
                this.left ??= 30;
                clearTimeout(this.wait);
                this.wait = setTimeout(() => this.count(), 300);
            };
            this.leave = (e) => this.left !== null && !this.busy && e.target.matches('input,textarea,.ProseMirror') && this.send(false);
            form.addEventListener('input', this.edited);
            form.addEventListener('keydown', this.edited);
            form.addEventListener('focusout', this.leave);
            this.timer = setInterval(() => {
                if (this.left === null || this.busy) return;
                this.left = Math.max(0, this.left - 1);
                if (!this.left) this.send(true);
            }, 1000);
            // Boshqa amaldan keyin (blok qo'shish, tiklash, saqlash) son qayta sanaladi.
            this.off = Livewire.hook('morphed', () => setTimeout(() => this.count(), 400));
            this.clear = () => { this.left = null; this.saved = null; };
            window.addEventListener('cms-saved', this.clear);
        },
        destroy() {
            clearInterval(this.timer);
            this.off?.();
            window.removeEventListener('cms-saved', this.clear);
        },
        count() {
            const text = [...document.querySelectorAll('.cms-blocks .ProseMirror')].map((e) => e.innerText || e.textContent).join(' ');
            this.words = (text.match(/[\p{L}\p{N}][\p{L}\p{N}'’‘ʻʼ`-]*/gu) ?? []).length;
        },
        async send(store) {
            this.busy = true;
            if (store) this.left = null;
            try {
                const { saved, seo } = await this.$wire.autosave(store);
                window.dispatchEvent(new CustomEvent('cms-seo', { detail: seo }));
                if (store) {
                    this.saved = saved;
                    this.failed = !saved;
                }
            } catch {
                if (store) {
                    this.failed = true;
                    this.left = 30;
                }
            }
            this.busy = false;
        },
        label() {
            if (this.failed) return cmsText('Zaxira nusxa olinmadi');
            if (this.left !== null) return cmsText('Zaxira nusxa: :value', '0:' + String(this.left).padStart(2, '0'));
            return this.saved ? cmsText('Zaxira nusxa olindi, :value', this.saved) : cmsText('Zaxira nusxa yoqilgan');
        },
    })));

    document.addEventListener('alpine:init', () => Alpine.data('cmsInsert', () => ({
        visible: false, open: false, top: 0, left: 0,

        init() {
            // Muharrir obyekti Alpine kuzatuvidan tashqarida turadi: proksi orqali ProseMirror ishlamaydi.
            this.$root.cmsTarget = null;
            this.update = () => requestAnimationFrame(() => this.place());
            document.addEventListener('selectionchange', this.update);
            document.addEventListener('keyup', this.update);
            this.added = (e) => this.reveal(e.detail.key);
            window.addEventListener('cms-block-added', this.added);
        },
        destroy() {
            document.removeEventListener('selectionchange', this.update);
            document.removeEventListener('keyup', this.update);
            window.removeEventListener('cms-block-added', this.added);
        },
        place() {
            if (this.open || this.$root.contains(document.activeElement)) return;
            const dom = document.activeElement?.closest?.('.cms-text-block .ProseMirror');
            const editor = dom?.editor;
            let target = null;
            if (editor?.isEditable && this.$root.closest('.cms-blocks').contains(dom)) {
                const { $from, empty } = editor.state.selection;
                if (empty && $from.depth === 1 && $from.parent.type.name === 'paragraph' && !$from.parent.content.size) {
                    const line = editor.view.nodeDOM($from.before(1))?.getBoundingClientRect?.();
                    const area = this.$root.closest('.cms-blocks').getBoundingClientRect();
                    const box = root(dom);
                    if (line) {
                        target = { item: dom.closest('[x-sortable-item]').getAttribute('x-sortable-item'), index: $from.index(0), key: box.dataset.richEditorKey, editor };
                        this.top = line.top + line.height / 2 - area.top;
                        this.left = box.getBoundingClientRect().left - area.left;
                    }
                }
            }
            this.$root.cmsTarget = target;
            this.visible = !!target;
        },
        refocus() {
            this.$root.cmsTarget?.editor.commands.focus();
        },
        toggle() {
            this.open = !this.open;
            if (!this.open) return this.refocus();
            this.$nextTick(() => {
                this.$refs.menu.querySelector('button')?.focus({ preventScroll: true });
                this.$refs.menu.scrollIntoView({ block: 'nearest' });
            });
        },
        close(back = false) {
            if (!this.open) return;
            this.open = false;
            back ? this.refocus() : this.update();
        },
        move(step) {
            const items = [...this.$refs.menu.querySelectorAll('button')];
            items[(items.indexOf(document.activeElement) + step + items.length) % items.length].focus();
        },
        insert(block) {
            const { item, index, key } = this.$root.cmsTarget;
            this.open = this.visible = false;
            this.$wire.mountAction('split', { item, index, block }, { schemaComponent: key.slice(0, key.indexOf(`.${item}.`)) });
        },
        reveal(key) {
            setTimeout(() => {
                const el = document.querySelector(`[x-sortable-item="${key}"]`);
                el?.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
                el?.querySelector('.fi-fo-builder-item-content :is(input:not([type=hidden]),textarea,button)')?.focus({ preventScroll: true });
            }, 80);
        },
    })));
})();

/* Menyu quruvchi. Daraxt shu yerda o'zgaradi, server ro'yxat beradi, tekshiradi va saqlaydi (EditMenu). */
document.addEventListener('alpine:init', () => Alpine.data('cmsMenu', (config) => {
    let next = 0, call = 0, box;
    const plain = (v) => JSON.parse(JSON.stringify(v));
    const stamp = (items) => items.map((i) => ({ ...i, label: { ...i.label }, id: `b${++next}`, children: stamp(i.children ?? []) }));
    const bare = (items) => items.map(({ info, children, id, label, ...i }) => ({ ...i, label: Object.fromEntries(Object.entries(label).filter(([, v]) => v?.trim()).sort()), children: bare(children) }));

    return {
        items: stamp(config.items), saved: '', open: null, errors: {}, said: '', dragging: false, saving: false,
        tab: 'page', search: '', list: [], picked: [], loading: true, adding: false, link: { url: '', label: '', error: '' },

        init() {
            box = this.$root;
            this.saved = JSON.stringify(bare(plain(this.items)));
            this.leave = (e) => this.dirty && e.preventDefault();
            window.addEventListener('beforeunload', this.leave);
            this.load();
        },
        destroy() {
            window.removeEventListener('beforeunload', this.leave);
        },
        get dirty() {
            return JSON.stringify(bare(plain(this.items))) !== this.saved;
        },

        /* Ro'yxat */
        code: (row) => `${row.kind}-${row.entry_id ?? row.category_id ?? row.archive}`,
        show(tab) {
            Object.assign(this, { tab, search: '', picked: [], list: [] });
            if (tab !== 'url') this.load();
        },
        async load() {
            const mine = ++call;
            this.loading = true;
            try {
                const list = await this.$wire.catalog(this.tab, this.search);
                if (mine === call) {
                    this.list = list;
                    this.picked = this.picked.filter((p) => list.some((row) => this.code(row) === p));
                }
            } finally {
                if (mine === call) this.loading = false;
            }
        },
        used(row) {
            const has = (list) => list.some((n) => (n.kind !== 'url' && this.code(n) === this.code(row)) || has(n.children));
            return has(this.items);
        },
        push(rows) {
            const items = stamp(plain(rows));
            this.items.push(...items);
            this.say(items[items.length - 1].id);
            this.$nextTick(() => box.querySelector(`[data-id="${items[items.length - 1].id}"]`)?.scrollIntoView({ block: 'nearest' }));
            return items;
        },
        add() {
            this.push(this.list.filter((row) => this.picked.includes(this.code(row))));
            this.picked = [];
        },
        async addLink() {
            const label = this.link.label.trim(), url = await this.$wire.link(this.link.url);
            this.link.error = ! url ? cmsText('Havola noto\'g\'ri. Masalan: /aloqa yoki https://sayt.uz') : (label ? '' : cmsText('Havola matnini yozing.'));
            if (this.link.error) return;
            this.push([{ kind: 'url', url, label: { [config.main]: label }, new_tab: false, children: [], info: { type: config.type, title: '', gone: false, path: '', titles: {}, live: [] } }]);
            this.link = { url: '', label: '', error: '' };
        },

        /* Daraxt */
        find(id, list = this.items, parent = null) {
            for (const [index, node] of list.entries()) {
                if (node.id === id) return { node, list, index, parent };
                const inner = this.find(id, node.children, node);
                if (inner) return inner;
            }
        },
        title(node) {
            return node.label[config.main]?.trim() || node.info.title || Object.values(node.label).find((v) => v?.trim()) || node.url || '...';
        },
        hint(node, code) {
            return node.info.titles[code] || (node.kind === 'url' && code !== config.main ? node.label[config.main] ?? '' : '');
        },
        missing(node, code) {
            if (node.info.gone) return false;
            return node.kind === 'url' ? ! node.label[code]?.trim() : node.info.live.length > 0 && ! node.info.live.includes(code);
        },
        level(id) {
            const { parent } = this.find(id);
            return parent ? this.level(parent.id) + 1 : 1;
        },
        height(node) {
            return 1 + Math.max(0, ...node.children.map((c) => this.height(c)));
        },
        /* Band ichkilari bilan birga shu otaning ichiga sig'adimi */
        fits(id, parent) {
            const { node } = this.find(id);
            return id !== parent && ! this.find(parent, node.children) && this.level(parent) + this.height(node) <= config.depth;
        },
        can(id, way) {
            const at = this.find(id);
            if (! at) return false;
            return { up: at.index > 0, down: at.index < at.list.length - 1, in: at.index > 0 && this.fits(id, at.list[at.index - 1].id), out: !! at.parent }[way];
        },
        move(id, way) {
            if (! this.can(id, way)) return;
            const { node, list, index, parent } = this.find(id);
            const up = way === 'out' ? this.find(parent.id) : null;
            list.splice(index, 1);
            if (way === 'in') list[index - 1].children.push(node);
            else if (way === 'out') up.list.splice(up.index + 1, 0, node);
            else list.splice(index + (way === 'up' ? -1 : 1), 0, node);
            this.say(id);
        },
        key(e, id) {
            const way = { ArrowUp: 'up', ArrowDown: 'down', ArrowRight: 'in', ArrowLeft: 'out' }[e.key];
            if (! way) return;
            e.preventDefault();
            this.move(id, way);
            this.$nextTick(() => box.querySelector(`[data-grip="${id}"]`)?.focus());
        },
        say(id) {
            const { node, list, index, parent } = this.find(id);
            this.said = `${this.title(node)}: ${parent ? this.title(parent) + ', ' : ''}${index + 1} / ${list.length}`;
        },
        /* Ichki bandlar o'chmaydi, o'chirilgan bandning o'rniga chiqadi. */
        remove(id) {
            const { node, list, index } = this.find(id);
            list.splice(index, 1, ...node.children);
            delete this.errors[id];
            this.open = null;
        },
        sortable(el) {
            const self = this, rows = (list) => [...list.children].filter((c) => c.matches('li'));
            Sortable.create(el, {
                group: { name: 'cms-menu', put: (to, from, item) => ! to.el.dataset.parent || self.fits(item.dataset.id, to.el.dataset.parent) },
                draggable: 'li', handle: '.cms-node-grip', animation: 150, forceFallback: true, fallbackOnBody: true, fallbackTolerance: 4, swapThreshold: .6, emptyInsertThreshold: 8, ghostClass: 'is-ghost',
                // Sichqoncha ortidan yuradigan nusxani Alpine ishga tushirmasin
                onChoose: ({ item }) => item.setAttribute('x-ignore', ''),
                onUnchoose: ({ item }) => item.removeAttribute('x-ignore'),
                onStart: ({ item }) => { self.dragging = item.dataset.id; self.open = null; },
                onEnd({ item, from, to, oldDraggableIndex: old, newDraggableIndex: now }) {
                    self.dragging = false;
                    // Element joyiga qaytadi, ro'yxatni Alpine o'zi chizadi
                    item.remove();
                    from.insertBefore(item, rows(from)[old] ?? null);
                    if (from === to && old === now) return;
                    const id = item.dataset.id, { node, list, index } = self.find(id);
                    const target = to.dataset.parent ? self.find(to.dataset.parent).node.children : self.items;
                    list.splice(index, 1);
                    target.splice(now, 0, node);
                    self.say(id);
                },
            });
        },

        reset() {
            this.items = stamp(JSON.parse(JSON.stringify(config.items)));
            this.errors = {};
            this.open = null;
        },
        async save() {
            if (this.saving || ! this.dirty) return;
            this.saving = true;
            try {
                const sent = plain(this.items), { errors, items } = await this.$wire.save(sent.map(function strip({ info, children, ...i }) { return { ...i, children: children.map(strip) }; }));
                this.errors = Array.isArray(errors) ? {} : errors;
                this.open = Object.keys(this.errors)[0] ?? null;
                if (items) {
                    config.items = items;
                    this.reset();
                    this.saved = JSON.stringify(bare(plain(this.items)));
                }
            } finally {
                this.saving = false;
            }
        },
    };
}));
