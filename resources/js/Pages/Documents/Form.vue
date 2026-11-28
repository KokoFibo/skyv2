<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import FormField from '../../Components/FormField.vue';
import RichEditor from '../../Components/RichEditor.vue';
import { calcTotals, money, toDate, toYmd, TYPE_META } from '../../lib/format';

defineOptions({ layout: AppLayout });
const props = defineProps({
    type: String,
    document: Object,
    customers: Array,
    packages: Array,
    contracts: { type: Array, default: () => [] },
});

const meta = TYPE_META[props.type];
const isEdit = !!props.document;
const isInvoice = props.type === 'invoice';
const isContract = props.type === 'contract';
const hasPricing = !isContract;
const hasDescription = !isInvoice;
const dateField = { invoice: 'invoice_date', quotation: 'quotation_date', contract: 'contract_date' }[props.type];

const today = new Date();
const plusDays = (n) => { const d = new Date(); d.setDate(d.getDate() + n); return d; };
const blank = () => ({ package: '', description: '', price: 0, qty: 1 });
const d = props.document;

const form = useForm({
    customer_id: d?.customer_id ?? null,
    contract_id: d?.contract_id ?? null,
    [dateField]: toDate(d?.[dateField]) ?? today,
    due_date: toDate(d?.due_date) ?? plusDays(14),
    begin_date: toDate(d?.begin_date) ?? today,
    end_date: toDate(d?.end_date) ?? plusDays(365),
    tax: d?.tax ?? 0,
    discount: d?.discount ?? 0,
    notes: d?.notes ?? '',
    file: null,
    items: d?.items?.length ? d.items.map((i) => ({ ...i, description: i.description || '' })) : [blank()],
});

const totals = computed(() => calcTotals(form.items, form.discount, form.tax));
const pick = ref(null);

const addBlank = () => form.items.push(blank());
const addPackage = (id) => {
    const p = props.packages.find((x) => x.id === id);
    if (!p) return;
    form.items.push({ package: p.name, description: p.description || '', price: p.price, qty: 1 });
    pick.value = null;
};
const removeItem = (i) => form.items.splice(i, 1);
const move = (i, dir) => { const j = i + dir; if (j < 0 || j >= form.items.length) return; [form.items[i], form.items[j]] = [form.items[j], form.items[i]]; };

const customerContracts = computed(() => props.contracts.filter((c) => c.customer_id === form.customer_id));
const loadFromContract = () => {
    const c = props.contracts.find((x) => x.id === form.contract_id);
    if (c?.items?.length) form.items = c.items.map((i) => ({ ...i, description: '' }));
};

const submit = () => {
    form
        .transform((data) => ({
            ...data,
            [dateField]: toYmd(data[dateField]),
            due_date: toYmd(data.due_date),
            begin_date: toYmd(data.begin_date),
            end_date: toYmd(data.end_date),
            ...(isEdit ? { _method: 'put' } : {}),
        }))
        .post(isEdit ? route(`${meta.route}.update`, d.id) : route(`${meta.route}.store`), { forceFormData: true, preserveScroll: true });
};

const itemError = (i, field) => form.errors[`items.${i}.${field}`];
</script>

<template>
    <Head :title="`${isEdit ? 'Edit' : 'New'} ${meta.label.toLowerCase()}`" />
    <PageHeader :title="isEdit ? `Edit ${meta.label.toLowerCase()} ${d.number}` : `New ${meta.label.toLowerCase()}`" subtitle="Fill in the details and review the summary on the right.">
        <Link :href="isEdit ? route(`${meta.route}.show`, d.id) : route(`${meta.route}.index`)"><Button label="Cancel" severity="secondary" outlined /></Link>
    </PageHeader>

    <form class="grid items-start gap-6 xl:grid-cols-[1fr_22rem]" @submit.prevent="submit">
        <div class="space-y-6">
            <!-- Details -->
            <section class="surface-card p-6">
                <h2 class="mb-4 text-base font-semibold text-slate-900">Details</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField label="Customer" required class="sm:col-span-2" :error="form.errors.customer_id">
                        <Select v-model="form.customer_id" :options="customers" optionLabel="label" optionValue="id" filter placeholder="Select a customer" fluid :invalid="!!form.errors.customer_id" />
                    </FormField>

                    <FormField :label="`${meta.label} date`" required :error="form.errors[dateField]">
                        <DatePicker v-model="form[dateField]" dateFormat="dd M yy" showIcon iconDisplay="input" fluid />
                    </FormField>
                    <FormField v-if="isInvoice" label="Due date" required :error="form.errors.due_date">
                        <DatePicker v-model="form.due_date" dateFormat="dd M yy" showIcon iconDisplay="input" fluid />
                    </FormField>

                    <template v-if="isContract">
                        <FormField label="Contract start" required :error="form.errors.begin_date"><DatePicker v-model="form.begin_date" dateFormat="dd M yy" showIcon iconDisplay="input" fluid /></FormField>
                        <FormField label="Contract end" required :error="form.errors.end_date"><DatePicker v-model="form.end_date" dateFormat="dd M yy" showIcon iconDisplay="input" fluid /></FormField>
                    </template>

                    <FormField v-if="isInvoice" label="Linked contract" class="sm:col-span-2" :error="form.errors.contract_id" hint="Optional. Shown on the invoice PDF.">
                        <div class="flex gap-2">
                            <Select v-model="form.contract_id" :options="customerContracts" optionLabel="number" optionValue="id" showClear :placeholder="form.customer_id ? (customerContracts.length ? 'Select a contract' : 'No open contracts for this customer') : 'Select a customer first'" :disabled="!customerContracts.length" class="flex-1" />
                            <Button type="button" label="Use its items" icon="pi pi-download" severity="secondary" outlined :disabled="!form.contract_id" @click="loadFromContract" />
                        </div>
                    </FormField>

                    <FormField v-if="isContract" label="Signed contract (PDF)" class="sm:col-span-2" :error="form.errors.file" :hint="d?.file_name ? `Current file: ${d.file_name}. Choose a new one to replace it.` : 'Optional. PDF, up to 5 MB.'">
                        <div class="flex items-center gap-3">
                            <FileUpload mode="basic" accept="application/pdf" customUpload :multiple="false" chooseLabel="Choose PDF" @select="(e) => (form.file = e.files[0])" />
                            <span v-if="form.file" class="text-sm text-slate-600">{{ form.file.name }}</span>
                        </div>
                    </FormField>

                    <FormField label="Notes" class="sm:col-span-2" :error="form.errors.notes" hint="Printed on the PDF.">
                        <Textarea v-model="form.notes" rows="2" autoResize fluid />
                    </FormField>
                </div>
            </section>

            <!-- Items -->
            <section class="surface-card p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-slate-900">{{ isInvoice ? 'Items' : 'Packages & scope' }}</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <Select v-model="pick" :options="packages" optionLabel="name" optionValue="id" filter placeholder="Add from packages…" class="w-56" @update:modelValue="addPackage" />
                        <Button type="button" label="Blank item" icon="pi pi-plus" severity="secondary" outlined @click="addBlank" />
                    </div>
                </div>
                <small v-if="form.errors.items" class="mb-3 block text-rose-600">{{ form.errors.items }}</small>

                <div class="space-y-4">
                    <div v-for="(item, i) in form.items" :key="i" class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <div class="grid gap-3 sm:grid-cols-12">
                            <FormField :label="i === 0 ? 'Name' : undefined" class="sm:col-span-6" :error="itemError(i, 'package')"><InputText v-model="item.package" placeholder="Package name" fluid /></FormField>
                            <FormField :label="i === 0 ? 'Price (IDR)' : undefined" class="sm:col-span-3" :error="itemError(i, 'price')"><InputNumber v-model="item.price" :min="0" locale="en-US" fluid /></FormField>
                            <FormField :label="i === 0 ? 'Qty' : undefined" class="sm:col-span-1" :error="itemError(i, 'qty')"><InputNumber v-model="item.qty" :min="1" :useGrouping="false" fluid /></FormField>
                            <div class="flex items-end justify-end gap-1 sm:col-span-2">
                                <Button type="button" icon="pi pi-arrow-up" text rounded severity="secondary" :disabled="i === 0" @click="move(i, -1)" />
                                <Button type="button" icon="pi pi-arrow-down" text rounded severity="secondary" :disabled="i === form.items.length - 1" @click="move(i, 1)" />
                                <Button type="button" icon="pi pi-trash" text rounded severity="danger" :disabled="form.items.length === 1" @click="removeItem(i)" />
                            </div>
                        </div>
                        <div v-if="hasDescription" class="mt-3">
                            <p class="mb-1.5 text-sm font-medium text-slate-700">Scope / description</p>
                            <RichEditor v-model="item.description" min-height="120px" />
                            <small v-if="itemError(i, 'description')" class="text-rose-600">{{ itemError(i, 'description') }}</small>
                        </div>
                        <p v-if="hasPricing" class="mt-2 text-right text-sm text-slate-500">Line total: <span class="font-semibold text-slate-800">{{ money((item.price || 0) * (item.qty || 0)) }}</span></p>
                    </div>
                </div>
            </section>
        </div>

        <!-- Summary -->
        <aside class="surface-card space-y-4 p-6 xl:sticky xl:top-6">
            <h2 class="text-base font-semibold text-slate-900">Summary</h2>
            <template v-if="hasPricing">
                <FormField label="Discount (IDR)" :error="form.errors.discount"><InputNumber v-model="form.discount" :min="0" locale="en-US" fluid /></FormField>
                <FormField label="Tax (%)" :error="form.errors.tax" hint="Withheld tax: the total is grossed-up so you receive the amount after tax.">
                    <InputNumber v-model="form.tax" :min="0" :max="50" :minFractionDigits="0" :maxFractionDigits="1" suffix=" %" fluid />
                </FormField>
                <dl class="space-y-2 border-t border-slate-100 pt-4 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ money(totals.subtotal) }}</dd></div>
                    <div v-if="form.discount > 0" class="flex justify-between"><dt class="text-slate-500">Discount</dt><dd>− {{ money(form.discount) }}</dd></div>
                    <div v-if="form.tax > 0" class="flex justify-between"><dt class="text-slate-500">Tax ({{ form.tax }}%)</dt><dd>{{ money(totals.taxAmount) }}</dd></div>
                    <div class="flex items-center justify-between rounded-xl bg-sky-50 px-4 py-3 text-base font-semibold text-sky-800"><dt>Total</dt><dd>{{ money(totals.total) }}</dd></div>
                </dl>
            </template>
            <div v-else class="rounded-xl bg-sky-50 px-4 py-3 text-sm text-sky-900">
                <p class="text-xs text-sky-700">Contract value</p>
                <p class="text-lg font-semibold">{{ money(totals.subtotal) }}</p>
            </div>
            <Button type="submit" :label="isEdit ? 'Save changes' : `Create ${meta.label.toLowerCase()}`" icon="pi pi-check" fluid size="large" :loading="form.processing" />
        </aside>
    </form>
</template>
