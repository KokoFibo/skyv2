<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useConfirm } from 'primevue/useconfirm';
import AppLayout from '../../Layouts/AppLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import FormField from '../../Components/FormField.vue';

defineOptions({ layout: AppLayout });
defineProps({ customers: Array });

const confirm = useConfirm();
const search = ref('');
const visible = ref(false);
const editing = ref(null);
const salutations = ['Mr.', 'Mrs.', 'Ms.', 'Dr.', 'Prof.'];

const form = useForm({ salutation: 'Mr.', name: '', job_title: '', company: '', address: '', mobile: '', email: '', notes: '', is_active: true });

const openCreate = () => { editing.value = null; form.reset(); form.clearErrors(); visible.value = true; };
const openEdit = (c) => {
    editing.value = c;
    form.defaults({ ...c, is_active: !!c.is_active }).reset();
    form.clearErrors();
    visible.value = true;
};
const submit = () => {
    const opts = { preserveScroll: true, onSuccess: () => (visible.value = false) };
    editing.value ? form.put(route('customers.update', editing.value.id), opts) : form.post(route('customers.store'), opts);
};
const remove = (c) => confirm.require({
    header: 'Delete customer', message: `Delete ${c.name}? Existing documents keep their data.`, icon: 'pi pi-exclamation-triangle',
    rejectProps: { label: 'Cancel', severity: 'secondary', outlined: true }, acceptProps: { label: 'Delete', severity: 'danger' },
    accept: () => router.delete(route('customers.destroy', c.id), { preserveScroll: true }),
});
</script>

<template>
    <Head title="Customers" />
    <PageHeader title="Customers" subtitle="People and companies you do business with.">
        <Button label="New customer" icon="pi pi-plus" @click="openCreate" />
    </PageHeader>

    <div class="surface-card p-4 sm:p-6">
        <DataTable :value="customers" dataKey="id" paginator :rows="12" :rowsPerPageOptions="[12, 25, 50]" :globalFilterFields="['name', 'company', 'email', 'mobile']" :filters="{ global: { value: search, matchMode: 'contains' } }" rowHover>
            <template #header>
                <IconField class="w-full sm:w-80"><InputIcon class="pi pi-search" /><InputText v-model="search" placeholder="Search customers…" fluid /></IconField>
            </template>
            <Column field="name" header="Name" sortable>
                <template #body="{ data }"><span class="font-medium text-slate-900">{{ data.salutation }} {{ data.name }}</span><span v-if="data.job_title" class="block text-xs text-slate-500">{{ data.job_title }}</span></template>
            </Column>
            <Column field="company" header="Company" sortable />
            <Column header="Contact">
                <template #body="{ data }"><span class="block text-sm">{{ data.email }}</span><span class="block text-xs text-slate-500">{{ data.mobile }}</span></template>
            </Column>
            <Column header="Status" sortable field="is_active">
                <template #body="{ data }"><Tag :value="data.is_active ? 'Active' : 'Inactive'" :severity="data.is_active ? 'success' : 'secondary'" rounded /></template>
            </Column>
            <Column header="" class="w-28">
                <template #body="{ data }">
                    <div class="flex justify-end gap-1">
                        <Button icon="pi pi-pencil" text rounded severity="secondary" v-tooltip.top="'Edit'" @click="openEdit(data)" />
                        <Button icon="pi pi-trash" text rounded severity="danger" v-tooltip.top="'Delete'" @click="remove(data)" />
                    </div>
                </template>
            </Column>
            <template #empty><p class="py-10 text-center text-slate-500">No customers found.</p></template>
        </DataTable>
    </div>

    <Dialog v-model:visible="visible" modal :header="editing ? 'Edit customer' : 'New customer'" :style="{ width: '40rem' }" :breakpoints="{ '768px': '95vw' }">
        <form class="grid gap-4 sm:grid-cols-6" @submit.prevent="submit">
            <FormField label="Title" class="sm:col-span-2" :error="form.errors.salutation">
                <Select v-model="form.salutation" :options="salutations" fluid showClear placeholder="—" />
            </FormField>
            <FormField label="Full name" required class="sm:col-span-4" :error="form.errors.name"><InputText v-model="form.name" fluid /></FormField>
            <FormField label="Company" class="sm:col-span-3" :error="form.errors.company"><InputText v-model="form.company" fluid /></FormField>
            <FormField label="Job title" class="sm:col-span-3" :error="form.errors.job_title"><InputText v-model="form.job_title" fluid /></FormField>
            <FormField label="Email" required class="sm:col-span-3" :error="form.errors.email"><InputText v-model="form.email" type="email" fluid /></FormField>
            <FormField label="Mobile" class="sm:col-span-3" :error="form.errors.mobile"><InputText v-model="form.mobile" fluid /></FormField>
            <FormField label="Address" class="sm:col-span-6" :error="form.errors.address"><Textarea v-model="form.address" rows="2" autoResize fluid /></FormField>
            <FormField label="Internal notes" class="sm:col-span-6" :error="form.errors.notes"><Textarea v-model="form.notes" rows="2" autoResize fluid /></FormField>
            <label class="flex items-center gap-2 text-sm sm:col-span-6"><ToggleSwitch v-model="form.is_active" /> Active customer</label>
            <div class="flex justify-end gap-2 pt-2 sm:col-span-6">
                <Button type="button" label="Cancel" severity="secondary" outlined @click="visible = false" />
                <Button type="submit" :label="editing ? 'Save changes' : 'Create customer'" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>
