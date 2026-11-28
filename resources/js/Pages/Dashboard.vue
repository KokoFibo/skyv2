<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';
import PageHeader from '../Components/PageHeader.vue';
import StatusTag from '../Components/StatusTag.vue';
import { money, fmtDate } from '../lib/format';

defineOptions({ layout: AppLayout });

const props = defineProps({ stats: Object, chart: Object, expiring: Array, recent_invoices: Array });

const cards = computed(() => [
    { label: 'Invoiced this month', value: money(props.stats.invoiced_this_month), icon: 'pi-chart-line', tone: 'sky' },
    { label: 'Paid this month', value: money(props.stats.paid_this_month), icon: 'pi-check-circle', tone: 'emerald' },
    { label: 'Outstanding', value: money(props.stats.outstanding), icon: 'pi-clock', tone: 'amber', note: props.stats.overdue_count ? `${props.stats.overdue_count} overdue` : 'Nothing overdue' },
    { label: 'Active customers', value: props.stats.active_customers, icon: 'pi-users', tone: 'violet', note: `${props.stats.active_contracts} active contracts · ${props.stats.open_quotations} open quotations` },
]);
const tones = {
    sky: 'bg-sky-50 text-sky-600', emerald: 'bg-emerald-50 text-emerald-600',
    amber: 'bg-amber-50 text-amber-600', violet: 'bg-violet-50 text-violet-600',
};

const chartData = computed(() => ({
    labels: props.chart.labels,
    datasets: [
        { label: 'Invoiced', data: props.chart.invoiced, backgroundColor: '#bae6fd', borderRadius: 8, borderSkipped: false },
        { label: 'Paid', data: props.chart.paid, backgroundColor: '#0ea5e9', borderRadius: 8, borderSkipped: false },
    ],
}));
const chartOptions = {
    maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: { callbacks: { label: (c) => ` ${c.dataset.label}: IDR ${Number(c.raw).toLocaleString('en-US')}` } } },
    scales: {
        x: { grid: { display: false } },
        y: { border: { display: false }, ticks: { callback: (v) => (v >= 1e6 ? `${v / 1e6}M` : v) } },
    },
};
</script>

<template>
    <Head title="Dashboard" />
    <PageHeader title="Dashboard" subtitle="A quick look at how the business is doing.">
        <Link :href="route('invoices.create')"><Button label="New invoice" icon="pi pi-plus" /></Link>
        <Link :href="route('quotations.create')"><Button label="New quotation" icon="pi pi-plus" severity="secondary" outlined /></Link>
    </PageHeader>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div v-for="c in cards" :key="c.label" class="surface-card p-5">
            <div class="flex items-start justify-between">
                <p class="text-sm font-medium text-slate-500">{{ c.label }}</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl" :class="tones[c.tone]"><i class="pi" :class="c.icon" /></span>
            </div>
            <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">{{ c.value }}</p>
            <p v-if="c.note" class="mt-1 text-xs text-slate-500">{{ c.note }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="surface-card p-6 xl:col-span-2">
            <h2 class="text-base font-semibold text-slate-900">Revenue, last 12 months</h2>
            <p class="mb-4 text-sm text-slate-500">Sent invoices vs. invoices marked as paid, by invoice date.</p>
            <div class="h-72"><Chart type="bar" :data="chartData" :options="chartOptions" class="h-full" /></div>
        </section>

        <section class="surface-card p-6">
            <h2 class="text-base font-semibold text-slate-900">Contracts ending soon</h2>
            <p class="mb-4 text-sm text-slate-500">Signed contracts ending within 60 days.</p>
            <ul v-if="expiring.length" class="divide-y divide-slate-100">
                <li v-for="c in expiring" :key="c.id">
                    <Link :href="route('contracts.show', c.id)" class="flex items-center justify-between gap-3 py-3 hover:text-sky-700">
                        <span class="min-w-0"><span class="block truncate text-sm font-medium">{{ c.customer }}</span><span class="text-xs text-slate-500">{{ c.number }}</span></span>
                        <span class="shrink-0 text-xs font-medium text-amber-600">{{ fmtDate(c.end_date) }}</span>
                    </Link>
                </li>
            </ul>
            <p v-else class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">No contracts are ending in the next 60 days.</p>
        </section>
    </div>

    <section class="surface-card mt-6 p-6">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-900">Recent invoices</h2>
            <Link :href="route('invoices.index')" class="text-sm font-medium text-sky-600 hover:text-sky-700">View all</Link>
        </div>
        <DataTable :value="recent_invoices" size="small" dataKey="id" @row-click="(e) => $inertia.visit(route('invoices.show', e.data.id))" rowHover class="cursor-pointer">
            <Column field="number" header="Number" />
            <Column field="customer" header="Customer" />
            <Column header="Date"><template #body="{ data }">{{ fmtDate(data.date) }}</template></Column>
            <Column header="Status"><template #body="{ data }"><StatusTag :status="data.status" /></template></Column>
            <Column header="Total" class="text-right"><template #body="{ data }"><span class="font-medium">{{ money(data.total) }}</span></template></Column>
            <template #empty><p class="py-6 text-center text-slate-500">No invoices yet.</p></template>
        </DataTable>
    </section>
</template>
