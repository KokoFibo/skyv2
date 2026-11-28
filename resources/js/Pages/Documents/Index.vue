<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import StatusTag from '../../Components/StatusTag.vue';
import { money, fmtDate, TYPE_META } from '../../lib/format';

defineOptions({ layout: AppLayout });
const props = defineProps({ type: String, documents: Array, statuses: Array });

const meta = computed(() => TYPE_META[props.type]);
const search = ref('');
const status = ref(null);

const rows = computed(() => (status.value ? props.documents.filter((d) => d.status === status.value) : props.documents));
const secondDateLabel = computed(() => ({ invoice: 'Due date', contract: 'Ends' }[props.type]));
const secondDate = (d) => (props.type === 'invoice' ? d.due_date : d.end_date);
const totalLabel = computed(() => (props.type === 'contract' ? 'Value' : 'Total'));

const isOverdue = (d) => props.type === 'invoice' && d.status === 'Emailed' && new Date(`${d.due_date}T23:59:59`) < new Date();
const open = (e) => router.visit(route(`${meta.value.route}.show`, e.data.id));
</script>

<template>
    <Head :title="meta.plural" />
    <PageHeader :title="meta.plural" :subtitle="`${documents.length} ${documents.length === 1 ? meta.label.toLowerCase() : meta.plural.toLowerCase()} in total`">
        <Link :href="route(`${meta.route}.create`)"><Button :label="`New ${meta.label.toLowerCase()}`" icon="pi pi-plus" /></Link>
    </PageHeader>

    <div class="surface-card p-4 sm:p-6">
        <DataTable :value="rows" dataKey="id" paginator :rows="12" :rowsPerPageOptions="[12, 25, 50]" rowHover class="cursor-pointer" @row-click="open"
            :globalFilterFields="['number', 'customer', 'company']" :filters="{ global: { value: search, matchMode: 'contains' } }">
            <template #header>
                <div class="flex flex-wrap items-center gap-3">
                    <IconField class="w-full sm:w-80"><InputIcon class="pi pi-search" /><InputText v-model="search" :placeholder="`Search by number or customer…`" fluid /></IconField>
                    <Select v-model="status" :options="statuses" showClear placeholder="All statuses" class="w-full sm:w-48" />
                </div>
            </template>
            <Column field="number" header="Number" sortable><template #body="{ data }"><span class="font-semibold text-sky-700">{{ data.number }}</span></template></Column>
            <Column field="customer" header="Customer" sortable>
                <template #body="{ data }"><span class="block font-medium text-slate-900">{{ data.customer }}</span><span v-if="data.company" class="text-xs text-slate-500">{{ data.company }}</span></template>
            </Column>
            <Column field="date" header="Date" sortable><template #body="{ data }">{{ fmtDate(data.date) }}</template></Column>
            <Column v-if="secondDateLabel" :header="secondDateLabel" sortable :field="type === 'invoice' ? 'due_date' : 'end_date'">
                <template #body="{ data }"><span :class="isOverdue(data) ? 'font-semibold text-rose-600' : ''">{{ fmtDate(secondDate(data)) }}</span><span v-if="isOverdue(data)" class="ml-1 text-xs text-rose-600">overdue</span></template>
            </Column>
            <Column field="status" header="Status" sortable><template #body="{ data }"><StatusTag :status="data.status" /></template></Column>
            <Column field="total" :header="totalLabel" sortable class="text-right"><template #body="{ data }"><span class="font-medium">{{ money(data.total) }}</span></template></Column>
            <template #empty><p class="py-10 text-center text-slate-500">Nothing here yet.</p></template>
        </DataTable>
    </div>
</template>
