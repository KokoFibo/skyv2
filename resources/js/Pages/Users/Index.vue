<script setup>
import { ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { useConfirm } from 'primevue/useconfirm';
import AppLayout from '../../Layouts/AppLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import FormField from '../../Components/FormField.vue';

defineOptions({ layout: AppLayout });
defineProps({ users: Array });

const me = usePage().props.auth.user;
const confirm = useConfirm();
const visible = ref(false);
const editing = ref(null);
const roles = [{ label: 'Admin', value: 'admin' }, { label: 'Super Admin', value: 'super_admin' }];
const form = useForm({ name: '', email: '', role: 'admin', is_active: true });

const openCreate = () => { editing.value = null; form.defaults({ name: '', email: '', role: 'admin', is_active: true }).reset(); form.clearErrors(); visible.value = true; };
const openEdit = (u) => { editing.value = u; form.defaults({ name: u.name, email: u.email, role: u.role, is_active: u.is_active }).reset(); form.clearErrors(); visible.value = true; };
const submit = () => {
    const opts = { preserveScroll: true, onSuccess: () => (visible.value = false) };
    editing.value ? form.put(route('admin.users.update', editing.value.id), opts) : form.post(route('admin.users.store'), opts);
};
const invite = (u) => router.post(route('admin.users.invite', u.id), {}, { preserveScroll: true });
const remove = (u) => confirm.require({
    header: 'Delete user', message: `Delete ${u.name}? They will no longer be able to sign in.`, icon: 'pi pi-exclamation-triangle',
    rejectProps: { label: 'Cancel', severity: 'secondary', outlined: true }, acceptProps: { label: 'Delete', severity: 'danger' },
    accept: () => router.delete(route('admin.users.destroy', u.id), { preserveScroll: true }),
});
</script>

<template>
    <Head title="Users" />
    <PageHeader title="Users" subtitle="There is no public registration. Invite people from here and they set their own password by email.">
        <Button label="Invite user" icon="pi pi-user-plus" @click="openCreate" />
    </PageHeader>

    <div class="surface-card p-4 sm:p-6">
        <DataTable :value="users" dataKey="id" rowHover>
            <Column header="User">
                <template #body="{ data }">
                    <div class="flex items-center gap-3">
                        <Avatar :label="data.name.slice(0, 1).toUpperCase()" shape="circle" class="!bg-sky-100 !text-sky-700" />
                        <div><span class="block font-medium text-slate-900">{{ data.name }} <span v-if="data.id === me.id" class="text-xs font-normal text-slate-400">(you)</span></span><span class="text-xs text-slate-500">{{ data.email }}</span></div>
                    </div>
                </template>
            </Column>
            <Column header="Role"><template #body="{ data }"><Tag :value="data.role === 'super_admin' ? 'Super Admin' : 'Admin'" :severity="data.role === 'super_admin' ? 'contrast' : 'info'" rounded /></template></Column>
            <Column header="Status">
                <template #body="{ data }">
                    <Tag v-if="!data.is_active" value="Disabled" severity="secondary" rounded />
                    <Tag v-else-if="data.pending" value="Invited" severity="warn" rounded />
                    <Tag v-else value="Active" severity="success" rounded />
                </template>
            </Column>
            <Column field="created_at" header="Created" />
            <Column header="" class="w-40">
                <template #body="{ data }">
                    <div class="flex justify-end gap-1">
                        <Button v-if="data.pending" icon="pi pi-send" text rounded severity="secondary" v-tooltip.top="'Resend invitation'" @click="invite(data)" />
                        <Button icon="pi pi-pencil" text rounded severity="secondary" v-tooltip.top="'Edit'" @click="openEdit(data)" />
                        <Button v-if="data.id !== me.id" icon="pi pi-trash" text rounded severity="danger" v-tooltip.top="'Delete'" @click="remove(data)" />
                    </div>
                </template>
            </Column>
        </DataTable>
    </div>

    <Dialog v-model:visible="visible" modal :header="editing ? 'Edit user' : 'Invite user'" :style="{ width: '30rem' }" :breakpoints="{ '600px': '95vw' }">
        <form class="space-y-4" @submit.prevent="submit">
            <FormField label="Full name" required :error="form.errors.name"><InputText v-model="form.name" fluid /></FormField>
            <FormField label="Email" required :error="form.errors.email"><InputText v-model="form.email" type="email" fluid /></FormField>
            <FormField label="Role" :error="form.errors.role"><Select v-model="form.role" :options="roles" optionLabel="label" optionValue="value" fluid /></FormField>
            <label v-if="editing" class="flex items-center gap-2 text-sm"><ToggleSwitch v-model="form.is_active" /> Account enabled</label>
            <Message v-if="!editing" severity="info" size="small">An email with a link to set a password will be sent to this address.</Message>
            <div class="flex justify-end gap-2 pt-2">
                <Button type="button" label="Cancel" severity="secondary" outlined @click="visible = false" />
                <Button type="submit" :label="editing ? 'Save changes' : 'Send invitation'" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>
