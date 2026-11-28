<script setup>
import { computed, ref } from 'vue';
import { BRAND_COLORS, PALETTE, lastColors, normalizeColor, recentColors, rememberColor } from '../lib/editorColors';

const props = defineProps({
    kind: { type: String, default: 'text' }, // text | highlight | cell
    current: { type: String, default: null }, // colour at the cursor / selection
    tooltip: { type: String, default: '' },
    disabled: Boolean,
});
const emit = defineEmits(['apply', 'clear']);

const pop = ref();
const hex = ref('#3f8aa8');
const last = computed(() => lastColors.value[props.kind]);
const shown = computed(() => normalizeColor(props.current) || last.value);
const currentHex = computed(() => normalizeColor(props.current));

const apply = (color) => {
    const c = normalizeColor(color);
    if (!c) return;
    emit('apply', c);
    rememberColor(props.kind, c);
    hex.value = c;
    pop.value?.hide();
};
const clear = () => {
    emit('clear');
    pop.value?.hide();
};
const onHex = () => {
    const c = normalizeColor(hex.value);
    if (c) hex.value = c;
};
const open = (e) => {
    hex.value = shown.value;
    pop.value.toggle(e);
};
const isLight = (c) => {
    const n = normalizeColor(c);
    if (!n) return true;
    const [r, g, b] = [1, 3, 5].map((i) => parseInt(n.slice(i, i + 2), 16));
    return r * 0.299 + g * 0.587 + b * 0.114 > 186;
};
</script>

<template>
    <div class="tb-split" :class="{ 'is-disabled': disabled }">
        <!-- main button: applies the last colour used -->
        <button type="button" class="tb tb-main" :disabled="disabled" v-tooltip.top="`${tooltip} — ${last}`" @click="apply(last)">
            <span v-if="kind === 'text'" class="flex flex-col items-center leading-none">
                <span class="text-[15px] font-bold">A</span>
                <span class="mt-0.5 h-[3px] w-4 rounded-full" :style="{ background: shown }" />
            </span>
            <span v-else-if="kind === 'highlight'" class="rounded px-1 text-[12px] font-semibold" :style="{ background: shown, color: isLight(shown) ? '#0f172a' : '#fff' }">ab</span>
            <span v-else class="flex flex-col items-center leading-none">
                <i class="pi pi-table text-[13px]" />
                <span class="mt-0.5 h-[3px] w-4 rounded-full" :style="{ background: shown }" />
            </span>
        </button>
        <button type="button" class="tb tb-caret" :disabled="disabled" v-tooltip.top="'More colours'" @click="open"><i class="pi pi-chevron-down text-[9px]" /></button>

        <Popover ref="pop">
            <div class="w-[17.5rem] space-y-3 text-sm">
                <div>
                    <p class="cp-label">Brand</p>
                    <div class="flex gap-1.5">
                        <button v-for="c in BRAND_COLORS" :key="c" type="button" class="cp-sw" :class="{ 'is-on': currentHex === c }" :style="{ background: c }" :title="c" @click="apply(c)" />
                    </div>
                </div>

                <div>
                    <p class="cp-label">Palette</p>
                    <div class="space-y-1.5">
                        <div v-for="(row, i) in PALETTE" :key="i" class="flex gap-1.5">
                            <button v-for="c in row" :key="c" type="button" class="cp-sw" :class="{ 'is-on': currentHex === c }" :style="{ background: c }" :title="c" @click="apply(c)" />
                        </div>
                    </div>
                </div>

                <div>
                    <p class="cp-label">Recent colours</p>
                    <div v-if="recentColors.length" class="flex flex-wrap gap-1.5">
                        <button v-for="c in recentColors" :key="c" type="button" class="cp-sw" :class="{ 'is-on': currentHex === c }" :style="{ background: c }" :title="c" @click="apply(c)" />
                    </div>
                    <p v-else class="text-xs text-slate-400">The colours you use will be remembered here.</p>
                </div>

                <div>
                    <p class="cp-label">Custom colour</p>
                    <div class="flex items-center gap-2">
                        <input v-model="hex" type="color" class="h-9 w-10 cursor-pointer rounded-lg border border-slate-200 bg-white p-0.5" />
                        <InputText v-model="hex" size="small" class="w-28 font-mono" maxlength="7" @blur="onHex" @keydown.enter.prevent="apply(hex)" />
                        <Button type="button" label="Apply" size="small" @click="apply(hex)" />
                    </div>
                </div>

                <button type="button" class="flex w-full items-center justify-center gap-2 rounded-lg border border-slate-200 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50" @click="clear">
                    <i class="pi pi-times text-[10px]" /> {{ kind === 'text' ? 'Automatic colour' : 'No colour' }}
                </button>
            </div>
        </Popover>
    </div>
</template>
