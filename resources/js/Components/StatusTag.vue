<script setup>
import { STATUS_SEVERITY } from '../lib/format';
defineProps({ status: String });
</script>

<template>
    <Tag :value="status" :severity="STATUS_SEVERITY[status] || 'secondary'" rounded />
</template>
