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

    const isBlock = (node) => node?.type.name === 'customBlock';
    const isBlank = (node) => node?.type.name === 'paragraph' && !node.content.size;

    const place = (editor) => {
        const { selection, doc } = editor.state, { $from } = selection;
        if (!$from.depth) return selection.to;
        const from = $from.before(1), node = doc.child($from.index(0));
        return isBlank(node) ? { from, to: from + node.nodeSize } : from + node.nodeSize;
    };
    const blockWindow = (box, args) => Livewire.find(box.closest('[wire\\:id]').getAttribute('wire:id')).mountAction('customBlock', args, { schemaComponent: box.dataset.richEditorKey });

    /* Blokdan oldin, keyin va ikki blok orasida doim yozish uchun satr turadi. */
    const tidy = (editor) => {
        const { tr, doc, schema } = editor.state, gaps = [];
        doc.forEach((node, pos, i) => {
            if (!isBlock(node)) return;
            if (!i || isBlock(doc.child(i - 1))) gaps.push(pos);
            if (i === doc.childCount - 1) gaps.push(pos + node.nodeSize);
        });
        if (!gaps.length) return;
        gaps.reverse().forEach((pos) => tr.insert(pos, schema.nodes.paragraph.create()));
        editor.view.dispatch(tr.setMeta('addToHistory', false));
    };
    const posOf = (editor, dom) => {
        let found = null;
        editor.state.doc.descendants((node, pos) => {
            if (found === null && isBlock(node) && editor.view.nodeDOM(pos) === dom) found = pos;
            return found === null;
        });
        return found;
    };
    const show = (editor, pos) => editor.view.nodeDOM(pos)?.scrollIntoView?.({ block: 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });

    /* Blokni bitta bo'lakdan oshirib suradi. Bo'sh satrlar hisobga olinmaydi. */
    const shift = (editor, pos, step) => {
        const { doc, tr } = editor.state, node = doc.nodeAt(pos), $pos = doc.resolve(pos);
        if ($pos.depth) return null;
        let i = $pos.index(0) + step;
        while (isBlank(doc.maybeChild(i)) && doc.maybeChild(i + step)) i += step;
        if (!doc.maybeChild(i)) return null;
        let to = 0;
        for (let n = 0; n < i + (step > 0 ? 1 : 0); n++) to += doc.child(n).nodeSize;
        tr.delete(pos, pos + node.nodeSize);
        to = tr.mapping.map(to);
        tr.insert(to, node);
        // Surilgan blok o'rnida ikkita bo'sh satr qolmasin.
        const gap = tr.mapping.map(pos, step > 0 ? -1 : 1), $gap = tr.doc.resolve(gap);
        if (!$gap.depth && isBlank($gap.nodeBefore) && isBlank($gap.nodeAfter)) {
            tr.delete(gap, gap + $gap.nodeAfter.nodeSize);
            to = tr.mapping.slice(tr.steps.length - 1).map(to);
        }
        editor.view.dispatch(tr);
        return to;
    };
    const focusBlock = (editor, pos, name) => requestAnimationFrame(() => {
        show(editor, pos);
        editor.view.nodeDOM(pos)?.querySelector?.(`[data-cms=${name}]`)?.focus({ preventScroll: true });
    });
    const ICONS = {
        up: 'M10 16V4m0 0L5 9m5-5 5 5', down: 'M10 4v12m0 0 5-5m-5 5-5-5', copy: 'M7 7V4h9v9h-3M4 7h9v9H4z',
    };
    const act = {
        up: (editor, pos) => act.move(editor, pos, -1, 'up'),
        down: (editor, pos) => act.move(editor, pos, 1, 'down'),
        move(editor, pos, step, name) {
            const to = shift(editor, pos, step);
            if (to === null) return;
            let node = editor.state.doc.nodeAt(to), at = to;
            tidy(editor);
            editor.state.doc.forEach((n, p) => n === node && (at = p));
            focusBlock(editor, at, name);
        },
        copy(editor, pos) {
            const node = editor.state.doc.nodeAt(pos), at = pos + node.nodeSize;
            editor.view.dispatch(editor.state.tr.insert(at, node.type.create(structuredClone(node.attrs))));
            tidy(editor);
            focusBlock(editor, at + 2, 'copy');
        },
    };

    /* Blok sarlavhasiga surish va nusxa tugmalari qo'shiladi. Tahrirlash va o'chirish tugmalari muharrirning o'zida bor. */
    const dress = (editor) => editor.view.dom.querySelectorAll('[data-type=customBlock]>.fi-fo-rich-editor-custom-block-header:not(.cms-ready)').forEach((head) => {
        head.classList.add('cms-ready');
        const type = head.parentElement.dataset.id, edit = head.querySelector('.fi-fo-rich-editor-custom-block-edit-btn-ctn');
        const own = document.createElement('div');
        own.className = 'cms-block-tools';
        for (const [name, label] of [['up', 'Yuqoriga'], ['down', 'Pastga'], ...(type === 'contact_form' ? [] : [['copy', 'Nusxa olish']])]) {
            const button = document.createElement('button');
            Object.assign(button, { type: 'button', className: 'fi-icon-btn', title: cmsText(label) });
            button.setAttribute('aria-label', cmsText(label));
            button.dataset.cms = name;
            button.innerHTML = `<svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${ICONS[name]}"/></svg>`;
            button.addEventListener('click', () => {
                const pos = posOf(editor, head.parentElement);
                if (pos !== null) act[name](editor, pos);
            });
            own.append(button);
        }
        head.querySelector('.fi-fo-rich-editor-custom-block-heading').after(own);
        if (edit) own.after(edit);
    });
    document.addEventListener('async-component-ready', (e) => {
        const box = e.target.closest?.('.cms-text-block .fi-async-component-content'), editor = tiptap(box);
        if (!editor?.isEditable) return;
        const dom = editor.view.dom, open = (block) => {
            const pos = posOf(editor, block), node = pos === null ? null : editor.state.doc.nodeAt(pos);
            if (node && block.querySelector('.cms-bp')) blockWindow(box, { id: node.attrs.id, config: node.attrs.config, mode: 'edit', at: pos });
        };
        tidy(editor);
        dress(editor);
        new MutationObserver(() => dress(editor)).observe(dom, { childList: true, subtree: true });
        dom.addEventListener('drop', () => setTimeout(() => tidy(editor)));
        dom.addEventListener('dblclick', (ev) => {
            const block = ev.target.closest('[data-type=customBlock]');
            if (block && !ev.target.closest('button')) open(block);
        });
        dom.addEventListener('click', (ev) => {
            const button = ev.target.closest('[data-testid=rich-editor-custom-block-edit-button]');
            if (!button) return;
            ev.preventDefault();
            ev.stopPropagation();
            open(button.closest('[data-type=customBlock]'));
        }, true);
    }, true);
    window.addEventListener('run-rich-editor-commands', (e) => {
        const box = document.querySelector(`.cms-text-block [data-rich-editor-key="${e.detail.key}"]`);
        if (!box || !e.detail.commands.some((c) => c.name === 'insertContentAt' || c.name === 'updateAttributes')) return;
        setTimeout(() => {
            const editor = tiptap(box);
            if (!editor) return;
            tidy(editor);
            const at = e.detail.commands[0].arguments[0], from = at?.from ?? at;
            // Blok hujjat boshida bo'lsa, undan oldin bitta bo'sh satr qo'shilgan bo'ladi.
            setTimeout(() => show(editor, isBlock(editor.state.doc.nodeAt(from)) ? from : from + 2), 60);
        });
    });

    window.cmsEditor = {
        /* Kursor turgan joyga blok qo'yadi: bo'sh satr o'rniga yoki satrdan keyin. */
        insert(el, block) {
            const box = root(el), editor = tiptap(box);
            if (editor) blockWindow(box, { id: block, mode: 'insert', at: place(editor) });
        },
        menu(el) {
            const box = root(el), editor = tiptap(box);
            if (editor) window.dispatchEvent(new CustomEvent('cms-insert-open', { detail: { box, editor, button: el } }));
        },
        color(el, kind) {
            const box = root(el), editor = tiptap(box);
            if (editor) window.dispatchEvent(new CustomEvent('cms-color-open', { detail: { editor, kind, button: el } }));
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
                    area.addEventListener('input', () => {
                        try {
                            editor.commands.setContent(area.value, { emitUpdate: true });
                        } catch { /* Blok kodi yarim yozilgan: keyingi harfda qayta uriniladi. */ }
                    });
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
            this.ready = () => setTimeout(() => this.count(), 300);
            document.addEventListener('async-component-ready', this.ready, true);
        },
        destroy() {
            clearInterval(this.timer);
            this.off?.();
            window.removeEventListener('cms-saved', this.clear);
            document.removeEventListener('async-component-ready', this.ready, true);
        },
        count() {
            const text = [...document.querySelectorAll('.cms-blocks .ProseMirror>*')].map((e) => (e.querySelector(':scope>.fi-fo-rich-editor-custom-block-preview') ?? e).innerText ?? '').join(' ');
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
        visible: false, open: false, tool: false, top: 0, left: 0,

        init() {
            // Muharrir obyekti Alpine kuzatuvidan tashqarida turadi: proksi orqali ProseMirror ishlamaydi.
            this.$root.cmsTarget = null;
            this.update = () => requestAnimationFrame(() => this.place());
            this.byTool = (e) => this.fromTool(e.detail);
            document.addEventListener('selectionchange', this.update);
            document.addEventListener('keyup', this.update);
            window.addEventListener('cms-insert-open', this.byTool);
        },
        destroy() {
            document.removeEventListener('selectionchange', this.update);
            document.removeEventListener('keyup', this.update);
            window.removeEventListener('cms-insert-open', this.byTool);
        },
        place() {
            if (this.open || this.$root.contains(document.activeElement)) return;
            const dom = document.activeElement?.closest?.('.cms-text-block .ProseMirror');
            const editor = dom?.editor;
            let target = null;
            if (editor?.isEditable && this.$root.closest('.cms-blocks').contains(dom)) {
                const { $from, empty } = editor.state.selection;
                if (empty && $from.depth === 1 && isBlank($from.parent)) {
                    const line = editor.view.nodeDOM($from.before(1))?.getBoundingClientRect?.();
                    const area = this.$root.closest('.cms-blocks').getBoundingClientRect();
                    const box = root(dom);
                    if (line) {
                        target = { box, editor };
                        this.top = line.top + line.height / 2 - area.top;
                        this.left = Math.max(box.getBoundingClientRect().left, 16) - area.left;
                    }
                }
            }
            this.tool = false;
            this.$root.cmsTarget = target;
            this.visible = !!target;
        },
        /* Asboblar panelidagi "Blok": menyu tugma ostida ochiladi, blok kursor turgan joyga tushadi. */
        fromTool({ box, editor, button }) {
            if (this.open && this.tool) return this.close(true);
            const area = this.$root.closest('.cms-blocks').getBoundingClientRect(), at = button.getBoundingClientRect();
            this.$root.cmsTarget = { box, editor };
            Object.assign(this, { tool: true, visible: true, open: false, top: at.bottom - area.top - 20, left: at.left - area.left });
            setTimeout(() => this.toggle());
        },
        refocus() {
            this.$root.cmsTarget?.editor.commands.focus();
        },
        toggle() {
            this.open = !this.open;
            if (!this.open) return this.refocus();
            // Asboblar paneli bosilgach kursorni matnga qaytaradi, fokus undan keyin qo'yiladi.
            setTimeout(() => {
                if (!this.open) return;
                this.$refs.menu.querySelector('button')?.focus({ preventScroll: true });
                this.$refs.menu.scrollIntoView({ block: 'nearest' });
            }, 60);
        },
        close(back = false) {
            if (!this.open) return;
            this.open = false;
            if (this.tool) this.visible = false;
            back ? this.refocus() : this.update();
        },
        move(step) {
            const items = [...this.$refs.menu.querySelectorAll('button')];
            items[(items.indexOf(document.activeElement) + step + items.length) % items.length].focus();
        },
        insert(block) {
            const { box, editor } = this.$root.cmsTarget;
            this.open = this.visible = false;
            blockWindow(box, { id: block, mode: 'insert', at: place(editor) });
        },
    })));

    /* Rang oynasi: matn va fon uchun istalgan rang. Tayyor ranglar qorong'i mavzuda o'zi moslashadi, qo'lda tanlangani o'zgarmaydi. */
    const hex = (() => {
        const ctx = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
        return (text) => {
            let v = text.trim();
            if (/^(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test(v)) v = '#' + v;
            if (!v || !CSS.supports('color', v) || /^(?:inherit|initial|unset|revert|revert-layer|currentcolor|transparent|var\(.*)$/i.test(v)) return null;
            if (v[0] === '#') return v.toLowerCase();
            ctx.clearRect(0, 0, 1, 1);
            ctx.fillStyle = v;
            ctx.fillRect(0, 0, 1, 1);
            const [r, g, b, a] = ctx.getImageData(0, 0, 1, 1).data;
            return a ? '#' + [r, g, b, ...(a < 255 ? [a] : [])].map((n) => n.toString(16).padStart(2, '0')).join('') : null;
        };
    })();
    const full = (c) => (c.length < 6 ? c.replace(/[0-9a-f]/gi, '$&$&') : c);
    const shade = (c) => [1, 3, 5].map((i) => parseInt(full(c).slice(i, i + 2), 16) / 255).map((v) => (v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4)).reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0);
    const contrast = (a, b) => ((x, y) => (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05))(shade(a), shade(b));

    document.addEventListener('alpine:init', () => Alpine.data('cmsColor', (colors) => ({
        open: false, kind: 'text', value: null, other: null, typed: '', wrong: false, top: 0, left: 0,

        init() {
            this.$root.cmsTarget = null;
            this.byTool = (e) => this.fromTool(e.detail);
            window.addEventListener('cms-color-open', this.byTool);
        },
        destroy() {
            window.removeEventListener('cms-color-open', this.byTool);
        },
        fromTool({ editor, kind, button }) {
            if (this.open && this.kind === kind) return this.close(true);
            const area = this.$root.closest('.cms-blocks').getBoundingClientRect(), at = button.getBoundingClientRect(), width = Math.min(288, innerWidth - 32);
            this.$root.cmsTarget = editor;
            this.kind = kind;
            this.top = at.bottom - area.top + 6;
            this.left = Math.min(at.left, innerWidth - width - 16) - area.left;
            this.word(editor);
            this.read();
            this.typed = this.value ? this.solid() : '';
            setTimeout(() => {
                this.open = true;
                setTimeout(() => this.open && this.$root.querySelector('.cms-color-list button')?.focus({ preventScroll: true }), 60);
            });
        },
        /* Hech narsa belgilanmagan bo'lsa, kursor turgan so'z bo'yaladi. */
        word(editor) {
            const { empty, $from } = editor.state.selection;
            if (!empty || !$from.parent.isTextblock) return;
            if (editor.isActive(this.mark())) return void editor.commands.extendMarkRange(this.mark());
            const text = $from.parent.textBetween(0, $from.parent.content.size, null, ' '), at = $from.parentOffset;
            const before = text.slice(0, at).match(/[\p{L}\p{N}'’‘ʻʼ`-]*$/u)[0].length, after = text.slice(at).match(/^[\p{L}\p{N}'’‘ʻʼ`-]*/u)[0].length;
            if (before + after) editor.commands.setTextSelection({ from: $from.pos - before, to: $from.pos + after });
        },
        mark() {
            return this.kind === 'text' ? 'textColor' : 'highlight';
        },
        read() {
            const editor = this.$root.cmsTarget, text = editor.getAttributes('textColor')['data-color'] ?? null, back = editor.getAttributes('highlight').color ?? null;
            [this.value, this.other] = this.kind === 'text' ? [text, back] : [back, text];
            this.wrong = false;
        },
        title() {
            return cmsText(this.kind === 'text' ? 'Matn rangi' : 'Matn foni');
        },
        presets() {
            return this.kind === 'text' ? colors : [['#fff3a3', 'Sariq'], ['#c9f2d6', 'Yashil'], ['#cfe3ff', 'Ko\'k'], ['#ffd6d1', 'Qizil'], ['#e7d9ff', 'Binafsha'], ['#ffe0b8', 'To\'q sariq'], ['#e3e8ef', 'Kulrang']]
                .map(([code, label]) => ({ code, label: cmsText(label), light: code, dark: code }));
        },
        pair(value) {
            const preset = colors.find((c) => c.code === value);
            return preset ? [preset.light, preset.dark] : [value, value];
        },
        solid() {
            return this.value?.startsWith('#') || colors.some((c) => c.code === this.value) ? full(this.pair(this.value)[0]).slice(0, 7) : '#1f5fbf';
        },
        pick(value, typed = false) {
            const editor = this.$root.cmsTarget;
            editor.chain().setMark(this.mark(), this.kind === 'text' ? { 'data-color': value } : { color: value }).run();
            this.value = value;
            this.wrong = false;
            if (!typed) this.typed = value.startsWith('#') ? value : this.solid();
        },
        type() {
            const value = hex(this.typed);
            this.wrong = !value && !!this.typed.trim();
            if (value) this.pick(value, true);
        },
        clear() {
            this.$root.cmsTarget.chain().extendMarkRange(this.mark()).unsetMark(this.mark()).run();
            this.value = null;
            this.typed = '';
            this.wrong = false;
        },
        /* Rang taqiqlanmaydi, faqat yomon o'qilishi mumkinligi aytiladi. */
        note() {
            if (this.wrong) return cmsText('Rang kodi noto\'g\'ri. Masalan: #1f5fbf');
            if (!this.value) return '';
            const [text, back] = this.kind === 'text' ? [this.value, this.other] : [this.other, this.value];
            if (!text) return '';
            const [light, dark] = this.pair(text), weak = (a, b) => contrast(a, b) < 3;
            if (back) return weak(shade(back) > 0.2 ? light : dark, back) ? cmsText('Bu matn va fon rangi birga yomon o\'qiladi.') : '';
            const day = weak(light, '#ffffff'), night = weak(dark, '#0b181b');
            return day && night ? cmsText('Bu rang yomon o\'qiladi.') : (day ? cmsText('Oq fonda yomon o\'qiladi.') : (night ? cmsText('Qorong\'i mavzuda yomon o\'qiladi.') : ''));
        },
        close(back = false) {
            if (!this.open) return;
            this.open = false;
            if (back) this.$root.cmsTarget?.commands.focus();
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
