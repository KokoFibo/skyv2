<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useFlash } from './useFlash';

useFlash();

const page = usePage();
const user = computed(() => page.props.auth.user);
const mobileOpen = ref(false);
const userMenu = ref();

const sections = computed(() => {
    const s = [
        { title: 'Overview', items: [{ label: 'Dashboard', icon: 'pi-home', href: route('dashboard'), match: '/dashboard' }] },
        {
            title: 'Sales',
            items: [
                { label: 'Quotations', icon: 'pi-file-edit', href: route('quotations.index'), match: '/quotations' },
                { label: 'Contracts', icon: 'pi-file-check', href: route('contracts.index'), match: '/contracts' },
                { label: 'Invoices', icon: 'pi-receipt', href: route('invoices.index'), match: '/invoices' },
            ],
        },
        {
            title: 'Data',
            items: [
                { label: 'Customers', icon: 'pi-users', href: route('customers.index'), match: '/customers' },
                { label: 'Packages', icon: 'pi-box', href: route('packages.index'), match: '/packages' },
            ],
        },
    ];
    if (user.value.role === 'super_admin') {
        s.push({
            title: 'Administration',
            items: [
                { label: 'Users', icon: 'pi-id-card', href: route('admin.users.index'), match: '/admin/users' },
                { label: 'Import database', icon: 'pi-database', href: route('admin.import.index'), match: '/admin/import' },
            ],
        });
    }
    return s;
});

const isActive = (match) => page.url.startsWith(match);

const menu = [
    { label: 'My profile', icon: 'pi pi-user', command: () => router.visit(route('profile.edit')) },
    { separator: true },
    { label: 'Sign out', icon: 'pi pi-sign-out', command: () => router.post(route('logout')) },
];
</script>

<template>
    <div class="min-h-screen">
        <!-- Mobile backdrop -->
        <div v-if="mobileOpen" class="fixed inset-0 z-30 bg-slate-900/40 backdrop-blur-sm lg:hidden" @click="mobileOpen = false" />

        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-72 flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0"
            :class="mobileOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex h-16 items-center gap-3 px-6">
                <img src="/images/logo.png" alt="" class="h-8" />
            </div>
            <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-4">
                <div v-for="section in sections" :key="section.title">
                    <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ section.title }}</p>
                    <Link
                        v-for="item in section.items"
                        :key="item.label"
                        :href="item.href"
                        class="group mb-0.5 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition"
                        :class="isActive(item.match) ? 'bg-sky-50 text-sky-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'"
                        @click="mobileOpen = false"
                    >
                        <i class="pi text-base" :class="[item.icon, isActive(item.match) ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-600']" />
                        {{ item.label }}
                    </Link>
                </div>
            </nav>
            <div class="border-t border-slate-100 p-4">
                <button class="flex w-full items-center gap-3 rounded-xl p-2 text-left transition hover:bg-slate-50" @click="(e) => userMenu.toggle(e)">
                    <Avatar :label="user.initials" shape="circle" class="!bg-sky-100 !text-sky-700" />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-slate-800">{{ user.name }}</span>
                        <span class="block truncate text-xs text-slate-500">{{ user.role === 'super_admin' ? 'Super Admin' : 'Admin' }}</span>
                    </span>
                    <i class="pi pi-ellipsis-v text-slate-400" />
                </button>
                <Menu ref="userMenu" :model="menu" popup />
            </div>
        </aside>

        <!-- Content -->
        <div class="lg:pl-72">
            <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200/70 bg-white/80 px-4 backdrop-blur lg:hidden">
                <Button icon="pi pi-bars" severity="secondary" text rounded @click="mobileOpen = true" />
                <img src="/images/logo.png" alt="" class="h-7" />
            </header>
            <main class="mx-auto max-w-7xl px-4 py-8 sm:px-8">
                <slot />
            </main>
        </div>

        <Toast position="top-right" />
        <ConfirmDialog />
    </div>
</template>
