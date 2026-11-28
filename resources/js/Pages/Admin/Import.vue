<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import FormField from '../../Components/FormField.vue';

defineOptions({ layout: AppLayout });
const props = defineProps({ preview: Object, result: Object });

const upload = useForm({ file: null });
const run = useForm({ token: '', confirm: '', with_users: false });

const sendPreview = () => upload.post(route('admin.import.preview'), { forceFormData: true, preserveScroll: true });
const sendImport = () => {
    run.token = props.preview.token;
    run.post(route('admin.import.run'), { preserveScroll: true, onSuccess: () => run.reset() });
};
const labels = { customers: 'Customers', packages: 'Packages', contracts: 'Contracts', invoices: 'Invoices', quotations: 'Quotations', users: 'Users' };
const data = computed(() => props.result || props.preview);
</script>

<template>
    <Head title="Import database" />
    <PageHeader title="Import database" subtitle="Bring over the data of the previous Sky application from a .sql dump." />

    <div class="grid max-w-5xl gap-6">
        <section class="surface-card p-6">
            <h2 class="text-base font-semibold text-slate-900">1 · Upload the dump</h2>
            <p class="mb-4 mt-1 text-sm text-slate-500">
                Export the old database (phpMyAdmin or <code class="rounded bg-slate-100 px-1">mysqldump</code>) and upload the .sql file. Nothing is changed until you confirm in step 2.
                The old one-row-per-item invoices, quotations and contracts are converted automatically.
            </p>
            <form class="flex flex-wrap items-center gap-3" @submit.prevent="sendPreview">
                <FileUpload mode="basic" accept=".sql" :maxFileSize="104857600" chooseLabel="Choose .sql file" customUpload :multiple="false" @select="(e) => (upload.file = e.files[0])" />
                <span v-if="upload.file" class="text-sm text-slate-600">{{ upload.file.name }}</span>
                <Button type="submit" label="Analyse file" icon="pi pi-search" :disabled="!upload.file" :loading="upload.processing" />
            </form>
            <small v-if="upload.errors.file" class="mt-2 block text-rose-600">{{ upload.errors.file }}</small>
        </section>

        <section v-if="data" class="surface-card p-6">
            <h2 class="text-base font-semibold text-slate-900">{{ result ? 'Import result' : '2 · Review what will be imported' }}</h2>
            <p v-if="preview && !result" class="mt-1 text-sm text-slate-500">File: {{ preview.file_name }}</p>

            <div class="mt-4 grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <div v-for="(label, key) in labels" :key="key" class="rounded-xl bg-slate-50 p-4 text-center">
                    <p class="text-2xl font-semibold text-slate-900">{{ data.counts[key] }}</p>
                    <p class="text-xs text-slate-500">{{ label }}</p>
                </div>
            </div>

            <Message v-if="data.warning_total" severity="warn" class="mt-4">
                <p class="font-medium">{{ data.warning_total }} warning(s)</p>
                <ul class="mt-1 list-disc pl-5 text-sm"><li v-for="w in data.warnings" :key="w">{{ w }}</li></ul>
            </Message>
            <Message v-if="result" severity="success" class="mt-4">The data has been imported. Contract PDF files uploaded in the old app must be copied to <code>storage/app/private/contracts</code> to be downloadable.</Message>

            <form v-if="preview && !result" class="mt-6 space-y-4 rounded-xl border border-rose-200 bg-rose-50/60 p-5" @submit.prevent="sendImport">
                <h3 class="font-semibold text-rose-800"><i class="pi pi-exclamation-triangle mr-1" /> This replaces your current data</h3>
                <p class="text-sm text-rose-900/80">All existing customers, packages, quotations, contracts and invoices in this system will be deleted and replaced by the content of the file. This cannot be undone — take a backup first.</p>
                <label class="flex items-center gap-2 text-sm"><Checkbox v-model="run.with_users" binary /> Also import users that do not exist yet (they keep their old passwords)</label>
                <FormField label="Type REPLACE to confirm" :error="run.errors.confirm">
                    <InputText v-model="run.confirm" placeholder="REPLACE" class="max-w-xs" />
                </FormField>
                <Button type="submit" label="Replace data and import" icon="pi pi-database" severity="danger" :disabled="run.confirm !== 'REPLACE'" :loading="run.processing" />
            </form>
        </section>
    </div>
</template>
