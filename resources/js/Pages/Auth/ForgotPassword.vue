<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '../../Layouts/GuestLayout.vue';
import FormField from '../../Components/FormField.vue';

defineOptions({ layout: GuestLayout });

const sent = ref(false);
const form = useForm({ email: '' });
const submit = () => form.post(route('password.email'), { onSuccess: () => (sent.value = true) });
</script>

<template>
    <Head title="Forgot password" />
    <h1 class="text-3xl font-semibold tracking-tight text-slate-900">Forgot your password?</h1>
    <p class="mb-8 mt-2 text-slate-500">Enter the email address of your account and we will send you a link to choose a new password.</p>

    <Message v-if="sent" severity="success" class="mb-5">If an account exists for that email, a reset link is on its way. Please check your inbox.</Message>

    <form class="space-y-5" @submit.prevent="submit">
        <FormField label="Email" for="email" :error="form.errors.email">
            <IconField>
                <InputIcon class="pi pi-envelope" />
                <InputText id="email" v-model="form.email" type="email" placeholder="you@company.com" fluid autofocus :invalid="!!form.errors.email" />
            </IconField>
        </FormField>
        <Button type="submit" label="Send reset link" fluid size="large" :loading="form.processing" />
        <div class="text-center">
            <Link :href="route('login')" class="text-sm font-medium text-sky-600 hover:text-sky-700"><i class="pi pi-arrow-left mr-1 text-xs" />Back to sign in</Link>
        </div>
    </form>
</template>
