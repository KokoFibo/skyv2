<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import FormField from '../../Components/FormField.vue';

defineOptions({ layout: AppLayout });
const props = defineProps({ profile: Object });

const info = useForm({ name: props.profile.name, email: props.profile.email });
const pwd = useForm({ current_password: '', password: '', password_confirmation: '' });

const saveInfo = () => info.patch(route('profile.update'), { preserveScroll: true });
const savePwd = () => pwd.put(route('profile.password'), { preserveScroll: true, onSuccess: () => pwd.reset(), onError: () => pwd.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="My profile" />
    <PageHeader title="My profile" subtitle="Manage your personal details and password." />

    <div class="grid max-w-5xl gap-6 lg:grid-cols-2">
        <section class="surface-card p-6">
            <div class="mb-5 flex items-center gap-4">
                <Avatar :label="profile.name.slice(0, 1).toUpperCase()" size="xlarge" shape="circle" class="!bg-sky-100 !text-sky-700" />
                <div>
                    <p class="font-semibold text-slate-900">{{ profile.name }}</p>
                    <p class="text-sm text-slate-500">{{ profile.role === 'super_admin' ? 'Super Admin' : 'Admin' }} · since {{ profile.member_since }}</p>
                </div>
            </div>
            <form class="space-y-4" @submit.prevent="saveInfo">
                <FormField label="Full name" :error="info.errors.name"><InputText v-model="info.name" fluid /></FormField>
                <FormField label="Email" :error="info.errors.email"><InputText v-model="info.email" type="email" fluid /></FormField>
                <div class="flex justify-end"><Button type="submit" label="Save profile" :loading="info.processing" /></div>
            </form>
        </section>

        <section class="surface-card p-6">
            <h2 class="mb-1 text-base font-semibold text-slate-900">Change password</h2>
            <p class="mb-5 text-sm text-slate-500">Use at least 8 characters.</p>
            <form class="space-y-4" @submit.prevent="savePwd">
                <FormField label="Current password" :error="pwd.errors.current_password"><Password v-model="pwd.current_password" :feedback="false" toggleMask fluid autocomplete="current-password" /></FormField>
                <FormField label="New password" :error="pwd.errors.password"><Password v-model="pwd.password" toggleMask fluid autocomplete="new-password" /></FormField>
                <FormField label="Confirm new password"><Password v-model="pwd.password_confirmation" :feedback="false" toggleMask fluid autocomplete="new-password" /></FormField>
                <div class="flex justify-end"><Button type="submit" label="Update password" :loading="pwd.processing" /></div>
            </form>
        </section>
    </div>
</template>
