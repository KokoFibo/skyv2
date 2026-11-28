import { ref } from 'vue';

/** Colours remembered by the rich text editor (shared by every editor on the page, kept in this browser). */
const read = (key, fallback) => {
    try {
        const raw = localStorage.getItem(key);
        return raw ? JSON.parse(raw) : fallback;
    } catch {
        return fallback;
    }
};
const write = (key, value) => {
    try {
        localStorage.setItem(key, JSON.stringify(value));
    } catch {
        /* storage may be unavailable (private mode) – the palette still works for this session */
    }
};

export const normalizeColor = (c) => {
    if (!c) return null;
    let v = String(c).trim().toLowerCase();
    const rgb = v.match(/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/);
    if (rgb) v = '#' + rgb.slice(1, 4).map((n) => Number(n).toString(16).padStart(2, '0')).join('');
    if (/^#[0-9a-f]{3}$/.test(v)) v = '#' + [...v.slice(1)].map((x) => x + x).join('');
    return /^#[0-9a-f]{6}$/.test(v) ? v : null;
};

export const recentColors = ref(read('sky:editor:recent', []));
export const lastColors = ref({ text: '#dc2626', highlight: '#fef08a', cell: '#d8eaf1', ...read('sky:editor:last', {}) });

export const rememberColor = (kind, color) => {
    const c = normalizeColor(color);
    if (!c) return;
    recentColors.value = [c, ...recentColors.value.filter((x) => x !== c)].slice(0, 12);
    lastColors.value = { ...lastColors.value, [kind]: c };
    write('sky:editor:recent', recentColors.value);
    write('sky:editor:last', lastColors.value);
};

export const BRAND_COLORS = ['#d8eaf1', '#a9cfdd', '#8fc3d6', '#3f8aa8', '#1b5470', '#0f2f40'];

const grays = ['#000000', '#1f2937', '#4b5563', '#6b7280', '#9ca3af', '#d1d5db', '#e5e7eb', '#f3f4f6', '#f9fafb', '#ffffff'];
const hues = [
    ['#991b1b', '#dc2626', '#f87171', '#fecaca'],
    ['#9a3412', '#ea580c', '#fb923c', '#fed7aa'],
    ['#a16207', '#eab308', '#facc15', '#fef08a'],
    ['#166534', '#16a34a', '#4ade80', '#bbf7d0'],
    ['#115e59', '#0d9488', '#2dd4bf', '#99f6e4'],
    ['#075985', '#0284c7', '#38bdf8', '#bae6fd'],
    ['#1e40af', '#2563eb', '#60a5fa', '#bfdbfe'],
    ['#3730a3', '#4f46e5', '#818cf8', '#c7d2fe'],
    ['#6b21a8', '#9333ea', '#c084fc', '#e9d5ff'],
    ['#9d174d', '#db2777', '#f472b6', '#fbcfe8'],
];
/** 5 rows x 10 columns: greys first, then four shades (dark → light) of ten hues. */
export const PALETTE = [grays, ...[0, 1, 2, 3].map((row) => hues.map((h) => h[row]))];
