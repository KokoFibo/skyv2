<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '../../Layouts/GuestLayout.vue';
import FormField from '../../Components/FormField.vue';

defineOptions({ layout: GuestLayout });

const form = useForm({ email: '', password: '', remember: false });
const submit = () => form.post(route('login.store'), { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Sign in" />
    <h1 class="text-3xl font-semibold tracking-tight text-slate-900">Welcome back</h1>
    <p class="mb-8 mt-2 text-slate-500">Sign in with your work account to continue.</p>
    <form class="space-y-5" @submit.prevent="submit">
        <FormField label="Email" for="email" :error="form.errors.email">
            <IconField>
                <InputIcon class="pi pi-envelope" />
                <InputText id="email" v-model="form.email" type="email" autocomplete="username" placeholder="you@company.com" fluid autofocus :invalid="!!form.errors.email" />
            </IconField>
        </FormField>
        <FormField label="Password" for="password" :error="form.errors.password">
            <Password v-model="form.password" inputId="password" :feedback="false" toggleMask fluid autocomplete="current-password" placeholder="••••••••" :invalid="!!form.errors.password" />
        </FormField>
        <div class="flex items-center justify-between">
            <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                <Checkbox v-model="form.remember" binary inputId="remember" /> Remember me
            </label>
            <Link :href="route('password.request')" class="text-sm font-medium text-sky-600 hover:text-sky-700">Forgot password?</Link>
        </div>
        <Button type="submit" label="Sign in" icon="pi pi-arrow-right" iconPos="right" fluid size="large" :loading="form.processing" />
    </form>
</template>
