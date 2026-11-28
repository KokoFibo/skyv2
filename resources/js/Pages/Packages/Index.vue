<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useConfirm } from 'primevue/useconfirm';
import AppLayout from '../../Layouts/AppLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import FormField from '../../Components/FormField.vue';
import RichEditor from '../../Components/RichEditor.vue';
import { money } from '../../lib/format';

defineOptions({ layout: AppLayout });
defineProps({ packages: Array });

const confirm = useConfirm();
const search = ref('');
const visible = ref(false);
const editing = ref(null);
const form = useForm({ name: '', price: 0, description: '' });

const openCreate = () => { editing.value = null; form.defaults({ name: '', price: 0, description: '' }).reset(); form.clearErrors(); visible.value = true; };
const openEdit = (p) => { editing.value = p; form.defaults({ name: p.name, price: p.price, description: p.description || '' }).reset(); form.clearErrors(); visible.value = true; };
const submit = () => {
    const opts = { preserveScroll: true, onSuccess: () => (visible.value = false) };
    editing.value ? form.put(route('packages.update', editing.value.id), opts) : form.post(route('packages.store'), opts);
};
const remove = (p) => confirm.require({
    header: 'Delete package', message: `Delete "${p.name}"? Documents that already use it are not affected.`, icon: 'pi pi-exclamation-triangle',
    rejectProps: { label: 'Cancel', severity: 'secondary', outlined: true }, acceptProps: { label: 'Delete', severity: 'danger' },
    accept: () => router.delete(route('packages.destroy', p.id), { preserveScroll: true }),
});
</script>

<template>
    <Head title="Packages" />
    <PageHeader title="Packages" subtitle="Reusable services with a default price and scope of work.">
        <Button label="New package" icon="pi pi-plus" @click="openCreate" />
    </PageHeader>

    <div class="surface-card p-4 sm:p-6">
        <DataTable :value="packages" dataKey="id" paginator :rows="10" :globalFilterFields="['name']" :filters="{ global: { value: search, matchMode: 'contains' } }" rowHover>
            <template #header>
                <IconField class="w-full sm:w-80"><InputIcon class="pi pi-search" /><InputText v-model="search" placeholder="Search packages…" fluid /></IconField>
            </template>
            <Column field="name" header="Package" sortable><template #body="{ data }"><span class="font-medium text-slate-900">{{ data.name }}</span></template></Column>
            <Column field="price" header="Price" sortable><template #body="{ data }">{{ money(data.price) }}</template></Column>
            <Column header="Scope">
                <template #body="{ data }"><div class="rich-content line-clamp-2 max-w-md text-xs text-slate-500" v-html="data.description" /></template>
            </Column>
            <Column header="" class="w-28">
                <template #body="{ data }">
                    <div class="flex justify-end gap-1">
                        <Button icon="pi pi-pencil" text rounded severity="secondary" @click="openEdit(data)" />
                        <Button icon="pi pi-trash" text rounded severity="danger" @click="remove(data)" />
                    </div>
                </template>
            </Column>
            <template #empty><p class="py-10 text-center text-slate-500">No packages yet.</p></template>
        </DataTable>
    </div>

    <Dialog v-model:visible="visible" modal :header="editing ? 'Edit package' : 'New package'" :style="{ width: '52rem' }" :breakpoints="{ '900px': '95vw' }">
        <form class="space-y-4" @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-3">
                <FormField label="Package name" required class="sm:col-span-2" :error="form.errors.name"><InputText v-model="form.name" fluid /></FormField>
                <FormField label="Price (IDR)" required :error="form.errors.price"><InputNumber v-model="form.price" :min="0" locale="en-US" fluid /></FormField>
            </div>
            <FormField label="Scope of work" :error="form.errors.description" hint="Used as the description on quotations.">
                <RichEditor v-model="form.description" min-height="220px" />
            </FormField>
            <div class="flex justify-end gap-2 pt-2">
                <Button type="button" label="Cancel" severity="secondary" outlined @click="visible = false" />
                <Button type="submit" :label="editing ? 'Save changes' : 'Create package'" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>
