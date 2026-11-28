<script setup>
defineProps({ label: String, error: String, hint: String, required: Boolean, for: String });
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label v-if="label" :for="$props.for" class="text-sm font-medium text-slate-700">
            {{ label }} <span v-if="required" class="text-rose-500">*</span>
        </label>
        <slot />
        <small v-if="error" class="text-rose-600">{{ error }}</small>
        <small v-else-if="hint" class="text-slate-500">{{ hint }}</small>
    </div>
</template>
