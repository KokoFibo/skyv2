<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useConfirm } from 'primevue/useconfirm';
import AppLayout from '../../Layouts/AppLayout.vue';
import StatusTag from '../../Components/StatusTag.vue';
import FormField from '../../Components/FormField.vue';
import { money, fmtDate, TYPE_META } from '../../lib/format';

defineOptions({ layout: AppLayout });
const props = defineProps({ type: String, document: Object, statuses: Array });

const meta = TYPE_META[props.type];
const d = computed(() => props.document);
const confirm = useConfirm();
const isContract = props.type === 'contract';
const canEmail = !isContract;

const pdfUrl = (extra = {}) => route(`${meta.route}.pdf`, { id: d.value.id, ...extra });
const statusMenu = ref();
const statusItems = computed(() => props.statuses.map((s) => ({
    label: s, disabled: s === d.value.status,
    command: () => router.patch(route(`${meta.route}.status`, d.value.id), { status: s }, { preserveScroll: true }),
})));

const emailVisible = ref(false);
const mail = useForm({ note: '', signature: true });
const sendMail = () => mail.post(route(`${meta.route}.email`, d.value.id), { preserveScroll: true, onSuccess: () => { emailVisible.value = false; mail.reset(); } });

const remove = () => confirm.require({
    header: `Delete ${meta.label.toLowerCase()}`, message: `Delete ${d.value.number}? This cannot be undone.`, icon: 'pi pi-exclamation-triangle',
    rejectProps: { label: 'Cancel', severity: 'secondary', outlined: true }, acceptProps: { label: 'Delete', severity: 'danger' },
    accept: () => router.delete(route(`${meta.route}.destroy`, d.value.id)),
});

const timeline = computed(() => !isContract ? [] : [
    { label: 'Sent', date: d.value.sent_at, icon: 'pi-send' },
    { label: 'Signed', date: d.value.signed_at, icon: 'pi-pencil' },
    { label: 'Done', date: d.value.done_at, icon: 'pi-check-circle' },
    { label: 'Cancelled', date: d.value.cancelled_at, icon: 'pi-ban' },
].filter((t) => t.date));
</script>

<template>
    <Head :title="d.number" />

    <div class="mb-6">
        <Link :href="route(`${meta.route}.index`)" class="text-sm font-medium text-slate-500 hover:text-sky-700"><i class="pi pi-arrow-left mr-1 text-xs" />{{ meta.plural }}</Link>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ d.number }}</h1>
                <StatusTag :status="d.status" />
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Button label="Status" icon="pi pi-flag" severity="secondary" outlined @click="(e) => statusMenu.toggle(e)" />
                <Menu ref="statusMenu" :model="statusItems" popup />
                <Link :href="route(`${meta.route}.edit`, d.id)"><Button label="Edit" icon="pi pi-pencil" severity="secondary" outlined /></Link>
                <template v-if="isContract">
                    <a v-if="d.has_file" :href="route('contracts.file', d.id)" target="_blank"><Button label="Signed PDF" icon="pi pi-download" severity="secondary" outlined /></a>
                </template>
                <template v-else>
                    <a :href="pdfUrl()" target="_blank"><Button label="Preview PDF" icon="pi pi-file-pdf" severity="secondary" outlined /></a>
                    <a :href="pdfUrl({ download: 1 })"><Button icon="pi pi-download" severity="secondary" outlined v-tooltip.top="'Download PDF'" /></a>
                </template>
                <Button v-if="canEmail" label="Send to customer" icon="pi pi-send" @click="emailVisible = true" />
                <Button icon="pi pi-trash" severity="danger" text rounded v-tooltip.top="'Delete'" @click="remove" />
            </div>
        </div>
    </div>

    <div class="grid items-start gap-6 xl:grid-cols-[1fr_20rem]">
        <article class="surface-card overflow-hidden">
            <div class="h-1.5 bg-gradient-to-r from-sky-700 via-sky-500 to-sky-200" />
            <div class="p-6 sm:p-8">
                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-sky-600">{{ type === 'invoice' ? 'Billed to' : type === 'quotation' ? 'Prepared for' : 'Client' }}</p>
                        <p class="mt-1 text-base font-semibold text-slate-900">{{ d.customer.full_name }}</p>
                        <p v-if="d.customer.company" class="text-sm text-slate-700">{{ d.customer.company }}</p>
                        <p v-if="d.customer.address" class="mt-1 text-sm text-slate-500">{{ d.customer.address }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ d.customer.email }}<span v-if="d.customer.mobile"> · {{ d.customer.mobile }}</span></p>
                    </div>
                    <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-1.5 text-sm sm:justify-self-end">
                        <dt class="text-slate-500">{{ meta.label }} date</dt><dd class="text-right">{{ fmtDate(d.date) }}</dd>
                        <template v-if="type === 'invoice'"><dt class="text-slate-500">Due date</dt><dd class="text-right font-semibold">{{ fmtDate(d.due_date) }}</dd></template>
                        <template v-if="type === 'invoice' && d.contract"><dt class="text-slate-500">Contract</dt><dd class="text-right"><Link :href="route('contracts.show', d.contract.id)" class="text-sky-700 hover:underline">{{ d.contract.number }}</Link></dd></template>
                        <template v-if="isContract"><dt class="text-slate-500">Period</dt><dd class="text-right">{{ fmtDate(d.begin_date) }} – {{ fmtDate(d.end_date) }}</dd></template>
                        <template v-if="d.emailed_at"><dt class="text-slate-500">Last emailed</dt><dd class="text-right">{{ d.emailed_at }}</dd></template>
                    </dl>
                </div>

                <div class="mt-8 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-sky-700 text-left text-[11px] uppercase tracking-wider text-white">
                                <th class="rounded-l-lg px-4 py-2.5">Item</th><th class="px-4 py-2.5 text-center">Qty</th><th class="rounded-r-lg px-4 py-2.5 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, i) in d.items" :key="i" class="border-b border-slate-100 align-top">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ item.package }}</p>
                                    <div v-if="item.description" class="rich-content mt-1 text-slate-600" v-html="item.description" />
                                </td>
                                <td class="px-4 py-3 text-center">{{ item.qty }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">{{ money(item.price * item.qty) }}<span v-if="type === 'quotation'" class="block text-xs text-slate-400">{{ money(item.price) }} each</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <dl class="ml-auto mt-6 w-full max-w-xs space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ money(d.subtotal) }}</dd></div>
                    <div v-if="d.discount > 0" class="flex justify-between"><dt class="text-slate-500">Discount</dt><dd>− {{ money(d.discount) }}</dd></div>
                    <div v-if="d.tax > 0" class="flex justify-between"><dt class="text-slate-500">Tax ({{ d.tax }}%)</dt><dd>{{ money(d.total - Math.max(0, d.subtotal - d.discount)) }}</dd></div>
                    <div class="flex justify-between rounded-xl bg-sky-50 px-4 py-3 text-base font-semibold text-sky-800"><dt>{{ isContract ? 'Value' : 'Total' }}</dt><dd>{{ money(d.total) }}</dd></div>
                </dl>

                <p v-if="d.notes" class="mt-6 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">{{ d.notes }}</p>
            </div>
        </article>

        <aside class="space-y-4">
            <section class="surface-card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Customer</h2>
                <p class="text-sm font-medium text-slate-800">{{ d.customer.full_name }}</p>
                <p class="text-sm text-slate-500">{{ d.customer.company }}</p>
                <a :href="`mailto:${d.customer.email}`" class="mt-2 block text-sm text-sky-700 hover:underline">{{ d.customer.email }}</a>
            </section>
            <section v-if="isContract" class="surface-card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Progress</h2>
                <ul class="space-y-3">
                    <li v-for="t in timeline" :key="t.label" class="flex items-center gap-3 text-sm">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-sky-50 text-sky-600"><i class="pi" :class="t.icon" /></span>
                        <span class="flex-1 text-slate-700">{{ t.label }}</span><span class="text-slate-500">{{ fmtDate(t.date) }}</span>
                    </li>
                </ul>
                <p v-if="d.file_name" class="mt-4 truncate text-xs text-slate-500"><i class="pi pi-paperclip mr-1" />{{ d.file_name }}</p>
            </section>
        </aside>
    </div>

    <Dialog v-model:visible="emailVisible" modal :header="`Send ${meta.label.toLowerCase()} to customer`" :style="{ width: '32rem' }" :breakpoints="{ '600px': '95vw' }">
        <form class="space-y-4" @submit.prevent="sendMail">
            <Message severity="info" size="small">The PDF will be attached and sent to <strong>{{ d.customer.email }}</strong>.</Message>
            <FormField label="Personal note (optional)" :error="mail.errors.note" hint="Shown above the summary in the email.">
                <Textarea v-model="mail.note" rows="3" autoResize fluid />
            </FormField>
            <label class="flex items-center gap-2 text-sm"><Checkbox v-model="mail.signature" binary /> Include signature on the PDF</label>
            <div class="flex justify-end gap-2 pt-2">
                <Button type="button" label="Cancel" severity="secondary" outlined @click="emailVisible = false" />
                <Button type="submit" label="Send email" icon="pi pi-send" :loading="mail.processing" />
            </div>
        </form>
    </Dialog>
</template>
