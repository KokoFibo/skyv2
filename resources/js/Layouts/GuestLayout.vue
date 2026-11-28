<script setup>
import { useFlash } from './useFlash';
useFlash();
</script>

<template>
    <div class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
        <!-- Brand panel -->
        <div class="relative hidden overflow-hidden bg-gradient-to-br from-sky-700 via-sky-600 to-cyan-500 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-white/10 blur-2xl" />
            <div class="absolute -bottom-32 -left-20 h-[28rem] w-[28rem] rounded-full bg-sky-300/20 blur-3xl" />
            <div class="relative flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/95 shadow-lg">
                    <img src="/images/bird.png" alt="" class="h-7 w-7 object-contain" />
                </span>
                <span class="text-lg font-semibold tracking-tight">{{ $page.props.company.name }}</span>
            </div>
            <div class="relative max-w-md">
                <h2 class="text-4xl font-semibold leading-tight tracking-tight">Quotations, contracts and invoices — in one calm workspace.</h2>
                <p class="mt-4 text-sky-50/90">Create polished documents in minutes, send them to customers with a click and keep track of every payment.</p>
                <div class="mt-8 flex flex-wrap gap-2 text-sm">
                    <span class="rounded-full bg-white/15 px-3 py-1 backdrop-blur">PDF in one click</span>
                    <span class="rounded-full bg-white/15 px-3 py-1 backdrop-blur">Email to customers</span>
                    <span class="rounded-full bg-white/15 px-3 py-1 backdrop-blur">Live dashboard</span>
                </div>
            </div>
            <p class="relative text-xs text-sky-100/80">© {{ new Date().getFullYear() }} {{ $page.props.company.name }}</p>
        </div>

        <!-- Form panel -->
        <div class="flex items-center justify-center bg-white px-6 py-12">
            <div class="w-full max-w-md">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <img src="/images/logo.png" alt="" class="h-9" />
                </div>
                <slot />
            </div>
        </div>
        <Toast position="top-right" />
    </div>
</template>
