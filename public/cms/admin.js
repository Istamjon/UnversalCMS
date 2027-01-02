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
    setTimeout(() => document.querySelector('.fi-sidebar-item.fi-active')?.scrollIntoView({ block: 'nearest' }), 250);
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
