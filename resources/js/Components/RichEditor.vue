<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Editor, EditorContent } from '@tiptap/vue-3';
import { Extension } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Underline from '@tiptap/extension-underline';
import Link from '@tiptap/extension-link';
import TextAlign from '@tiptap/extension-text-align';
import TextStyle from '@tiptap/extension-text-style';
import Color from '@tiptap/extension-color';
import FontFamily from '@tiptap/extension-font-family';
import Highlight from '@tiptap/extension-highlight';
import Table from '@tiptap/extension-table';
import TableRow from '@tiptap/extension-table-row';
import TableHeader from '@tiptap/extension-table-header';
import TableCell from '@tiptap/extension-table-cell';
import EditorColorTool from './EditorColorTool.vue';
import { normalizeColor } from '../lib/editorColors';

const props = defineProps({
    modelValue: { type: String, default: '' },
    minHeight: { type: String, default: '160px' },
});
const emit = defineEmits(['update:modelValue']);

/** Font size as a textStyle attribute (TipTap v2 has no built-in extension for it). */
const FontSize = Extension.create({
    name: 'fontSize',
    addOptions: () => ({ types: ['textStyle'] }),
    addGlobalAttributes() {
        return [{
            types: this.options.types,
            attributes: {
                fontSize: {
                    default: null,
                    parseHTML: (el) => el.style.fontSize || null,
                    renderHTML: (attrs) => (attrs.fontSize ? { style: `font-size: ${attrs.fontSize}` } : {}),
                },
            },
        }];
    },
    addCommands() {
        return {
            setFontSize: (size) => ({ chain }) => chain().setMark('textStyle', { fontSize: size }).run(),
            unsetFontSize: () => ({ chain }) => chain().setMark('textStyle', { fontSize: null }).removeEmptyTextStyle().run(),
        };
    },
});

/** Table cells / headers with a background colour. */
const cellColor = {
    backgroundColor: {
        default: null,
        parseHTML: (el) => el.style.backgroundColor || null,
        renderHTML: (attrs) => (attrs.backgroundColor ? { style: `background-color: ${attrs.backgroundColor}` } : {}),
    },
};
const ColorCell = TableCell.extend({ addAttributes() { return { ...this.parent?.(), ...cellColor }; } });
const ColorHeader = TableHeader.extend({ addAttributes() { return { ...this.parent?.(), ...cellColor }; } });

const tick = ref(0); // bumped on every editor transaction so toolbar state re-renders

const editor = new Editor({
    content: props.modelValue || '',
    extensions: [
        StarterKit,
        Underline,
        Link.configure({ openOnClick: false, autolink: true }),
        TextAlign.configure({ types: ['heading', 'paragraph'] }),
        TextStyle,
        FontSize,
        Color,
        FontFamily,
        Highlight.configure({ multicolor: true }),
        Table.configure({ resizable: true }),
        TableRow,
        ColorHeader,
        ColorCell,
    ],
    onUpdate: ({ editor }) => emit('update:modelValue', editor.isEmpty ? '' : editor.getHTML()),
    onTransaction: () => tick.value++,
});

const active = (name, attrs) => (tick.value, editor.isActive(name, attrs));
const can = (fn) => (tick.value, fn(editor.can().chain().focus()));

watch(() => props.modelValue, (value) => {
    if ((value || '') !== (editor.isEmpty ? '' : editor.getHTML())) {
        editor.commands.setContent(value || '', false);
    }
});
onBeforeUnmount(() => editor.destroy());

// ---- toolbar models
const fonts = [
    { label: 'Default', value: '' },
    { label: 'Arial', value: 'Arial, Helvetica, sans-serif' },
    { label: 'Verdana', value: 'Verdana, Geneva, sans-serif' },
    { label: 'Tahoma', value: 'Tahoma, Geneva, sans-serif' },
    { label: 'Trebuchet MS', value: "'Trebuchet MS', sans-serif" },
    { label: 'Georgia', value: 'Georgia, serif' },
    { label: 'Times New Roman', value: "'Times New Roman', Times, serif" },
    { label: 'Courier New', value: "'Courier New', monospace" },
];
const sizes = ['', '10px', '12px', '14px', '16px', '18px', '20px', '24px', '28px', '32px'].map((s) => ({ label: s ? s.replace('px', '') : 'Size', value: s }));
const blocks = [
    { label: 'Paragraph', value: 'p' },
    { label: 'Heading 1', value: 1 },
    { label: 'Heading 2', value: 2 },
    { label: 'Heading 3', value: 3 },
];

const currentFont = computed(() => (tick.value, editor.getAttributes('textStyle').fontFamily || ''));
const currentSize = computed(() => (tick.value, editor.getAttributes('textStyle').fontSize || ''));
const currentBlock = computed(() => {
    tick.value;
    for (const l of [1, 2, 3]) if (editor.isActive('heading', { level: l })) return l;
    return 'p';
});
const currentTextColor = computed(() => (tick.value, normalizeColor(editor.getAttributes('textStyle').color)));
const currentMarkColor = computed(() => (tick.value, normalizeColor(editor.getAttributes('highlight').color)));
const currentCellColor = computed(() => {
    tick.value;
    return normalizeColor(editor.getAttributes('tableCell').backgroundColor || editor.getAttributes('tableHeader').backgroundColor);
});
const inTable = computed(() => (tick.value, editor.isActive('table')));

const stats = computed(() => {
    tick.value;
    const text = editor.getText().trim();
    return { words: text ? text.split(/\s+/).length : 0, chars: text.length };
});

const setFont = (v) => (v ? editor.chain().focus().setFontFamily(v).run() : editor.chain().focus().unsetFontFamily().run());
const setSize = (v) => (v ? editor.chain().focus().setFontSize(v).run() : editor.chain().focus().unsetFontSize().run());
const setBlock = (v) => (v === 'p' ? editor.chain().focus().setParagraph().run() : editor.chain().focus().toggleHeading({ level: v }).run());

const setLink = () => {
    const prev = editor.getAttributes('link').href || '';
    const url = window.prompt('Link URL (leave empty to remove)', prev);
    if (url === null) return;
    if (url === '') return editor.chain().focus().extendMarkRange('link').unsetLink().run();
    editor.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
};

const setCell = (color) => editor.chain().focus().setCellAttribute('backgroundColor', color).run();

const tableMenu = ref();
const tableModel = ref([]);
const tableItems = () => [
    { label: 'Insert table (3 × 3)', icon: 'pi pi-table', command: () => editor.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run() },
    { separator: true },
    { label: 'Add column after', icon: 'pi pi-arrow-right', command: () => editor.chain().focus().addColumnAfter().run(), disabled: !can((c) => c.addColumnAfter().run()) },
    { label: 'Add row after', icon: 'pi pi-arrow-down', command: () => editor.chain().focus().addRowAfter().run(), disabled: !can((c) => c.addRowAfter().run()) },
    { label: 'Delete column', icon: 'pi pi-minus', command: () => editor.chain().focus().deleteColumn().run(), disabled: !can((c) => c.deleteColumn().run()) },
    { label: 'Delete row', icon: 'pi pi-minus', command: () => editor.chain().focus().deleteRow().run(), disabled: !can((c) => c.deleteRow().run()) },
    { separator: true },
    { label: 'Toggle header row', command: () => editor.chain().focus().toggleHeaderRow().run(), disabled: !can((c) => c.toggleHeaderRow().run()) },
    { label: 'Merge cells', command: () => editor.chain().focus().mergeCells().run(), disabled: !can((c) => c.mergeCells().run()) },
    { label: 'Split cell', command: () => editor.chain().focus().splitCell().run(), disabled: !can((c) => c.splitCell().run()) },
    { separator: true },
    { label: 'Delete table', icon: 'pi pi-trash', command: () => editor.chain().focus().deleteTable().run(), disabled: !can((c) => c.deleteTable().run()) },
];
const openTableMenu = (e) => {
    tableModel.value = tableItems();
    tableMenu.value.toggle(e);
};

/** Keep the text selection when the toolbar is clicked (except for real inputs / selects). */
const keepSelection = (e) => {
    if (e.target.closest('input, textarea, .p-select')) return;
    e.preventDefault();
};
</script>

<template>
    <div class="rich-editor overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition">
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50/80 px-3 py-2" @mousedown="keepSelection">
            <!-- text style -->
            <div class="tb-group">
                <Select :modelValue="currentBlock" :options="blocks" optionLabel="label" optionValue="value" size="small" class="tb-select w-[7.2rem]" @update:modelValue="setBlock" />
                <Select :modelValue="currentFont" :options="fonts" optionLabel="label" optionValue="value" size="small" class="tb-select w-[8.5rem]" @update:modelValue="setFont">
                    <template #value="{ value }"><span :style="{ fontFamily: value || 'inherit' }">{{ fonts.find((f) => f.value === value)?.label || 'Default' }}</span></template>
                    <template #option="{ option }"><span :style="{ fontFamily: option.value || 'inherit' }">{{ option.label }}</span></template>
                </Select>
                <Select :modelValue="currentSize" :options="sizes" optionLabel="label" optionValue="value" size="small" class="tb-select w-[5rem]" @update:modelValue="setSize" />
            </div>

            <!-- emphasis + colours -->
            <div class="tb-group">
                <button type="button" class="tb" :class="{ 'is-active': active('bold') }" v-tooltip.top="'Bold'" @click="editor.chain().focus().toggleBold().run()"><span class="font-bold">B</span></button>
                <button type="button" class="tb" :class="{ 'is-active': active('italic') }" v-tooltip.top="'Italic'" @click="editor.chain().focus().toggleItalic().run()"><span class="italic">I</span></button>
                <button type="button" class="tb" :class="{ 'is-active': active('underline') }" v-tooltip.top="'Underline'" @click="editor.chain().focus().toggleUnderline().run()"><span class="underline">U</span></button>
                <button type="button" class="tb" :class="{ 'is-active': active('strike') }" v-tooltip.top="'Strikethrough'" @click="editor.chain().focus().toggleStrike().run()"><span class="line-through">S</span></button>
                <span class="tb-sep" />
                <EditorColorTool kind="text" :current="currentTextColor" tooltip="Text colour" @apply="(c) => editor.chain().focus().setColor(c).run()" @clear="editor.chain().focus().unsetColor().run()" />
                <EditorColorTool kind="highlight" :current="currentMarkColor" tooltip="Highlight" @apply="(c) => editor.chain().focus().setHighlight({ color: c }).run()" @clear="editor.chain().focus().unsetHighlight().run()" />
            </div>

            <!-- paragraph -->
            <div class="tb-group">
                <button type="button" class="tb" :class="{ 'is-active': active({ textAlign: 'left' }) }" v-tooltip.top="'Align left'" @click="editor.chain().focus().setTextAlign('left').run()"><i class="pi pi-align-left" /></button>
                <button type="button" class="tb" :class="{ 'is-active': active({ textAlign: 'center' }) }" v-tooltip.top="'Center'" @click="editor.chain().focus().setTextAlign('center').run()"><i class="pi pi-align-center" /></button>
                <button type="button" class="tb" :class="{ 'is-active': active({ textAlign: 'right' }) }" v-tooltip.top="'Align right'" @click="editor.chain().focus().setTextAlign('right').run()"><i class="pi pi-align-right" /></button>
                <button type="button" class="tb" :class="{ 'is-active': active({ textAlign: 'justify' }) }" v-tooltip.top="'Justify'" @click="editor.chain().focus().setTextAlign('justify').run()"><i class="pi pi-align-justify" /></button>
                <span class="tb-sep" />
                <button type="button" class="tb" :class="{ 'is-active': active('bulletList') }" v-tooltip.top="'Bullet list'" @click="editor.chain().focus().toggleBulletList().run()"><i class="pi pi-list" /></button>
                <button type="button" class="tb" :class="{ 'is-active': active('orderedList') }" v-tooltip.top="'Numbered list'" @click="editor.chain().focus().toggleOrderedList().run()"><span class="text-xs font-bold">1.</span></button>
                <button type="button" class="tb" :class="{ 'is-active': active('blockquote') }" v-tooltip.top="'Quote'" @click="editor.chain().focus().toggleBlockquote().run()"><span class="text-base font-bold leading-none">”</span></button>
            </div>

            <!-- insert -->
            <div class="tb-group">
                <button type="button" class="tb" :class="{ 'is-active': active('link') }" v-tooltip.top="'Link'" @click="setLink"><i class="pi pi-link" /></button>
                <button type="button" class="tb" v-tooltip.top="'Divider line'" @click="editor.chain().focus().setHorizontalRule().run()"><i class="pi pi-minus" /></button>
                <button type="button" class="tb" :class="{ 'is-active': inTable }" v-tooltip.top="'Table'" @click="openTableMenu"><i class="pi pi-table" /><i class="pi pi-chevron-down ml-1 text-[9px]" /></button>
                <EditorColorTool v-if="inTable" kind="cell" :current="currentCellColor" tooltip="Cell colour" @apply="setCell" @clear="setCell(null)" />
                <Menu ref="tableMenu" :model="tableModel" popup />
            </div>

            <!-- history / clear -->
            <div class="tb-group ml-auto">
                <button type="button" class="tb" v-tooltip.top="'Clear formatting'" @click="editor.chain().focus().unsetAllMarks().clearNodes().run()"><i class="pi pi-eraser" /></button>
                <button type="button" class="tb" v-tooltip.top="'Undo'" @click="editor.chain().focus().undo().run()"><i class="pi pi-undo" /></button>
                <button type="button" class="tb" v-tooltip.top="'Redo'" @click="editor.chain().focus().redo().run()"><i class="pi pi-refresh" /></button>
            </div>
        </div>

        <EditorContent :editor="editor" :style="{ '--min-h': minHeight }" class="[&_.ProseMirror]:min-h-[var(--min-h)]" />

        <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/60 px-4 py-1.5 text-[11px] text-slate-400">
            <span>{{ stats.words }} {{ stats.words === 1 ? 'word' : 'words' }} · {{ stats.chars }} characters</span>
            <span v-if="inTable" class="text-sky-700">Table selected</span>
        </div>
    </div>
</template>
