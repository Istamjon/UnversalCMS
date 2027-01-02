/* Matn foni: istalgan rang. Muharrirdagi tayyor "highlight" belgisi o'rnini oladi, unda faqat bitta sariq rang bor edi.
   Fayl ochilmasa ham matn yo'qolmaydi, faqat fon rangi ko'rinmaydi. */
const isLight = (hex) => {
    hex = hex.slice(1);
    if (hex.length < 6) hex = hex.replace(/(.)/g, '$1$1');
    const alpha = hex.length === 8 ? parseInt(hex.slice(6), 16) / 255 : 1;
    const [r, g, b] = [0, 2, 4].map((i) => {
        const v = (parseInt(hex.slice(i, i + 2), 16) * alpha + 255 * (1 - alpha)) / 255;
        return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.2;
};
const HEX = /^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i;

const config = {
    name: 'highlight',
    parseHTML: () => [{ tag: 'mark' }],
    addAttributes: () => ({
        color: {
            default: null,
            parseHTML: (el) => (HEX.test(el.getAttribute('data-color') ?? '') ? el.getAttribute('data-color') : null),
            renderHTML: ({ color }) => {
                if (!HEX.test(color ?? '')) return {};
                const light = isLight(color);
                return { 'data-color': color, class: light ? 'on-light' : 'on-dark', style: `background-color: ${color}; color: ${light ? '#10262b' : '#ffffff'}` };
            },
        },
    }),
    renderHTML: ({ HTMLAttributes }) => ['mark', HTMLAttributes, 0],
};

export default { type: 'mark', name: 'highlight', parent: null, child: null, options: {}, storage: {}, config };
