<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '../../Layouts/GuestLayout.vue';
import FormField from '../../Components/FormField.vue';

defineOptions({ layout: GuestLayout });

const props = defineProps({ token: String, email: String, invite: Boolean });
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
const submit = () => form.post(route('password.update'), { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head :title="invite ? 'Set your password' : 'Choose a new password'" />
    <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ invite ? 'Set your password' : 'Choose a new password' }}</h1>
    <p class="mb-8 mt-2 text-slate-500">
        {{ invite ? 'Welcome! Create a password to activate your account.' : 'Pick a strong password you have not used before.' }}
    </p>
    <form class="space-y-5" @submit.prevent="submit">
        <FormField label="Email" for="email" :error="form.errors.email">
            <InputText id="email" v-model="form.email" type="email" fluid readonly class="!bg-slate-50" />
        </FormField>
        <FormField label="New password" for="password" :error="form.errors.password" hint="At least 8 characters.">
            <Password v-model="form.password" inputId="password" toggleMask fluid autocomplete="new-password" :invalid="!!form.errors.password" />
        </FormField>
        <FormField label="Confirm password" for="password_confirmation">
            <Password v-model="form.password_confirmation" inputId="password_confirmation" :feedback="false" toggleMask fluid autocomplete="new-password" />
        </FormField>
        <Button type="submit" :label="invite ? 'Activate account' : 'Reset password'" fluid size="large" :loading="form.processing" />
        <div class="text-center">
            <Link :href="route('login')" class="text-sm font-medium text-sky-600 hover:text-sky-700">Back to sign in</Link>
        </div>
    </form>
</template>
