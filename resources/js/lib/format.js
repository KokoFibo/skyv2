export const CURRENCY = 'IDR';

export const money = (n, cur = CURRENCY) => `${cur} ${Number(n || 0).toLocaleString('en-US')}`;

export const fmtDate = (s) =>
    s
        ? new Date(`${String(s).slice(0, 10)}T00:00:00`).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })
        : '—';

export const toDate = (s) => (s ? new Date(`${String(s).slice(0, 10)}T00:00:00`) : null);

export const toYmd = (d) => {
    if (!d) return null;
    const x = d instanceof Date ? d : new Date(d);
    return `${x.getFullYear()}-${String(x.getMonth() + 1).padStart(2, '0')}-${String(x.getDate()).padStart(2, '0')}`;
};

/** Same rule as the server: tax is a withholding % that is grossed-up, rounded to the nearest 1,000. */
export const calcTotals = (items, discount, tax) => {
    const subtotal = items.reduce((s, i) => s + (Number(i.price) || 0) * (Number(i.qty) || 0), 0);
    const base = Math.max(0, subtotal - (Number(discount) || 0));
    const t = Number(tax) || 0;
    const total = Math.round(((base / (100 - t)) * 100) / 1000) * 1000;
    return { subtotal, base, total, taxAmount: total - base };
};

export const STATUS_SEVERITY = {
    Draft: 'secondary',
    Emailed: 'info',
    Paid: 'success',
    Uncollectible: 'danger',
    Accepted: 'success',
    Rejected: 'danger',
    Sent: 'info',
    Signed: 'success',
    Done: 'contrast',
    Cancelled: 'danger',
};

export const TYPE_META = {
    invoice: { label: 'Invoice', plural: 'Invoices', icon: 'pi-receipt', route: 'invoices' },
    quotation: { label: 'Quotation', plural: 'Quotations', icon: 'pi-file-edit', route: 'quotations' },
    contract: { label: 'Contract', plural: 'Contracts', icon: 'pi-file-check', route: 'contracts' },
};
