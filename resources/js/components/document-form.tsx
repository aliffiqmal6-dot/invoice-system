import { Link, useForm } from '@inertiajs/react';
import { ClipboardPaste, Plus, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { discountSen, formatSen, lineAmountSen, parseSen } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { Button, Card, Field, Input, PageHeader, Select, Textarea } from './ui';

export interface LineInput {
    product_id: number | null;
    description: string;
    details: string;
    quantity: string;
    unit: string;
    unit_price: string;
}

export interface InstallmentInput {
    label: string;
    due_date: string;
    amount: string;
}

export interface DocumentInput {
    customer_id: number | null;
    issue_date: string;
    valid_until?: string;
    due_date?: string;
    event_date: string;
    event_time: string;
    venue: string;
    duration: string;
    booking_reference: string;
    notes: string;
    terms: string;
    discount_type: string;
    discount_value: string;
    items: LineInput[];
    installments?: InstallmentInput[];
    new_customer?: NewCustomer | null;
    revision_reason?: string;
}

export interface DocumentFormProps {
    type: 'quotation' | 'invoice';
    document: { id: number } | null;
    initial: DocumentInput;
    customers: { id: number; name: string; phone: string | null; address: string[] }[];
    revising?: { number: string; nextRevision: number } | null;
    products: { id: number; sku: string; name: string; description: string | null; unit: string; unitPrice: string }[];
    defaults: { paymentTermsDays: number; quotationValidDays: number; hasBankDetails: boolean };
    canManageCustomers: boolean;
    canManageProducts: boolean;
}

const emptyLine = (): LineInput => ({ product_id: null, description: '', details: '', quantity: '1', unit: '', unit_price: '' });

export interface NewCustomer {
    type?: string;
    name: string;
    contact_person?: string;
    phone: string;
    email: string;
    address_line1?: string;
    address_line2?: string;
    postcode?: string;
    city?: string;
    state?: string;
}

const blankCustomer = (): NewCustomer => ({ type: 'person', name: '', contact_person: '', phone: '', email: '', address_line1: '', address_line2: '', postcode: '', city: '', state: '' });

export function DocumentForm({ type, document, initial, customers, products, defaults, canManageCustomers, canManageProducts, revising = null }: DocumentFormProps) {
    const t = useT();
    const isInvoice = type === 'invoice';
    const base = isInvoice ? '/invoices' : '/quotations';
    const form = useForm<DocumentInput>({
        ...initial,
        items: initial.items,
        installments: isInvoice ? (initial.installments ?? []) : undefined,
    });
    const err = form.errors as Record<string, string | undefined>;

    const amounts = form.data.items.map((l) => lineAmountSen(l.quantity, l.unit_price));
    const subtotal = amounts.reduce<bigint>((sum, a) => sum + (a ?? 0n), 0n);
    const discount = discountSen(subtotal, form.data.discount_type, form.data.discount_value);
    const total = subtotal - discount;
    const installmentSum = (form.data.installments ?? []).reduce<bigint>((sum, i) => sum + (parseSen(i.amount) ?? 0n), 0n);

    const setLine = (index: number, patch: Partial<LineInput>) =>
        form.setData(
            'items',
            form.data.items.map((l, i) => (i === index ? { ...l, ...patch } : l)),
        );

    const [productSearch, setProductSearch] = useState('');
    const needle = productSearch.trim().toLowerCase();
    const matches = needle ? products.filter((p) => `${p.name} ${p.sku}`.toLowerCase().includes(needle)) : products;
    const productById = (id: number | null) => products.find((p) => p.id === id);

    // Adding the same product again increases its quantity instead of adding a duplicate line.
    const addProduct = (productId: number) => {
        const p = productById(productId);
        if (!p) return;
        const existing = form.data.items.findIndex((l) => l.product_id === p.id);
        if (existing >= 0) {
            const qty = form.data.items[existing]!.quantity;
            const next = /^\d+$/.test(qty) ? String(Number(qty) + 1) : qty;
            setLine(existing, { quantity: next });
            return;
        }
        form.setData('items', [
            ...form.data.items,
            { product_id: p.id, description: p.name, details: p.description ?? '', quantity: '1', unit: p.unit, unit_price: p.unitPrice },
        ]);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (document && revising) form.put(`${base}/${document.id}/revise`);
        else if (document) form.put(`${base}/${document.id}`);
        else form.post(base);
    };

    const text = (name: keyof DocumentInput, label: string, opts: { type?: string; hint?: string } = {}) => (
        <Field label={label} error={err[name]} hint={opts.hint}>
            {(id, d) => (
                <Input
                    id={id}
                    type={opts.type ?? 'text'}
                    value={String(form.data[name] ?? '')}
                    onChange={(e) => form.setData(name, e.target.value as never)}
                    aria-describedby={d}
                    aria-invalid={Boolean(err[name])}
                />
            )}
        </Field>
    );

    const title = revising
        ? t('Revise :number', { number: revising.number })
        : document
          ? isInvoice
              ? t('Edit invoice draft')
              : t('Edit quotation draft')
          : isInvoice
            ? t('New invoice')
            : t('New quotation');
    const nc = form.data.new_customer ?? null;
    const setNc = (patch: Partial<NewCustomer>) => form.setData('new_customer', { ...(nc ?? blankCustomer()), ...patch });
    const selected = customers.find((c) => c.id === form.data.customer_id) ?? null;

    return (
        <>
            <PageHeader eyebrow={isInvoice ? t('Invoices') : t('Quotations')} title={title} />

            <form onSubmit={submit} className="flex max-w-[960px] flex-col gap-4" noValidate>
                {revising && (
                    <Card title={t('Revision :rev', { rev: revising.nextRevision })}>
                        <p className="text-sm">
                            {t('You are changing :number after it was issued. The number stays the same, the client link shows the new version, and every earlier version is kept with its PDF.', { number: revising.number })}
                        </p>
                        <Field label={t('Reason for the change')} error={err.revision_reason} hint={t('For example: Client changed from Photobooth to 360 Booth.')}>
                            {(id, d) => (
                                <Textarea id={id} value={form.data.revision_reason ?? ''} onChange={(e) => form.setData('revision_reason', e.target.value)} aria-describedby={d} className="min-h-20" />
                            )}
                        </Field>
                    </Card>
                )}
                {!document && (
                    <BookingPaste
                        onParsed={(r) =>
                            form.setData({
                                ...form.data,
                                customer_id: r.customer.id,
                                new_customer: r.customer.id === null && r.customer.name ? { ...blankCustomer(), name: r.customer.name, phone: r.customer.phone ?? '', email: r.customer.email ?? '' } : null,
                                event_date: r.event_date ?? form.data.event_date,
                                event_time: r.event_time ?? form.data.event_time,
                                duration: r.duration ?? form.data.duration,
                                venue: r.venue ?? form.data.venue,
                                notes: r.notes ?? form.data.notes,
                                items: r.items.length ? r.items : form.data.items,
                                discount_type: r.discount_type,
                                discount_value: r.discount_value,
                            })
                        }
                    />
                )}

                <Card title={t('Customer')}>
                    {nc !== null && form.data.customer_id === null ? (
                        <div className="flex flex-col gap-4 rounded-md border border-ok bg-bg p-3">
                            <span className="text-sm font-bold text-ok">{t('New customer will be created when you save')}</span>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <Field label={t('Type')}>
                                    {(id) => (
                                        <Select id={id} value={nc.type ?? 'person'} onChange={(e) => setNc({ type: e.target.value })}>
                                            <option value="person">{t('Individual')}</option>
                                            <option value="company">{t('Company / organisation')}</option>
                                        </Select>
                                    )}
                                </Field>
                                <Field label={nc.type === 'company' ? t('Company name') : t('Full name')} error={err['new_customer.name']}>
                                    {(id, d) => <Input id={id} value={nc.name} onChange={(e) => setNc({ name: e.target.value })} aria-describedby={d} />}
                                </Field>
                                {nc.type === 'company' && (
                                    <Field label={t('Contact person')}>
                                        {(id) => <Input id={id} value={nc.contact_person ?? ''} onChange={(e) => setNc({ contact_person: e.target.value })} />}
                                    </Field>
                                )}
                                <Field label={t('Phone')} error={err['new_customer.phone']}>
                                    {(id, d) => <Input id={id} type="tel" value={nc.phone} onChange={(e) => setNc({ phone: e.target.value })} aria-describedby={d} />}
                                </Field>
                                <Field label={t('Email')} error={err['new_customer.email']}>
                                    {(id, d) => <Input id={id} type="email" value={nc.email} onChange={(e) => setNc({ email: e.target.value })} aria-describedby={d} />}
                                </Field>
                            </div>
                            <details className="rounded-sm border border-line bg-panel p-3" open={Boolean(nc.address_line1)}>
                                <summary className="min-h-11 cursor-pointer py-2 font-bold">{t('Billing address (optional)')}</summary>
                                <p className="mb-3 text-[13px] text-muted">
                                    {t('Fill in only if needed, e.g. a company or government office. Leave empty and the document can still be issued.')}
                                </p>
                                <div className="grid gap-3">
                                    <Field label={t('Address line 1')} error={err['new_customer.address_line1']}>
                                        {(id) => <Input id={id} value={nc.address_line1 ?? ''} onChange={(e) => setNc({ address_line1: e.target.value })} />}
                                    </Field>
                                    <Field label={t('Address line 2')}>
                                        {(id) => <Input id={id} value={nc.address_line2 ?? ''} onChange={(e) => setNc({ address_line2: e.target.value })} />}
                                    </Field>
                                    <div className="grid gap-3 sm:grid-cols-3">
                                        <Field label={t('Postcode')} error={err['new_customer.postcode']}>
                                            {(id) => <Input id={id} inputMode="numeric" value={nc.postcode ?? ''} onChange={(e) => setNc({ postcode: e.target.value })} />}
                                        </Field>
                                        <Field label={t('City')}>
                                            {(id) => <Input id={id} value={nc.city ?? ''} onChange={(e) => setNc({ city: e.target.value })} />}
                                        </Field>
                                        <Field label={t('State')}>
                                            {(id) => <Input id={id} value={nc.state ?? ''} onChange={(e) => setNc({ state: e.target.value })} />}
                                        </Field>
                                    </div>
                                </div>
                            </details>
                            {customers.length > 0 && (
                                <button type="button" onClick={() => form.setData('new_customer', null)} className="min-h-11 self-start text-sm font-bold text-brand">
                                    {t('Choose an existing customer instead')}
                                </button>
                            )}
                        </div>
                    ) : (
                        <>
                            {customers.length === 0 ? (
                                <p className="text-sm text-muted">{t('No customers yet.')}</p>
                            ) : (
                                <Field label={t('Customer')} error={err.customer_id}>
                                    {(id, d) => (
                                        <Select
                                            id={id}
                                            value={form.data.customer_id ?? ''}
                                            onChange={(e) => form.setData({ ...form.data, customer_id: e.target.value ? Number(e.target.value) : null, new_customer: null })}
                                            aria-describedby={d}
                                            aria-invalid={Boolean(err.customer_id)}
                                        >
                                            <option value="">{t('Choose a customer')}</option>
                                            {customers.map((c) => (
                                                <option key={c.id} value={c.id}>
                                                    {c.name}
                                                </option>
                                            ))}
                                        </Select>
                                    )}
                                </Field>
                            )}
                            {selected && (
                                <div className="flex flex-wrap items-start justify-between gap-2 rounded-sm bg-bg p-3 text-[13px]">
                                    <div className="flex flex-col">
                                        <span className="font-bold">{t('Billing address')}</span>
                                        {selected.address.length ? selected.address.map((l) => <span key={l}>{l}</span>) : <span className="text-muted">{t('None (optional)')}</span>}
                                    </div>
                                    {canManageCustomers && (
                                        <a href={`/customers/${selected.id}/edit`} target="_blank" rel="noopener" className="min-h-11 py-2 font-bold text-brand">
                                            {selected.address.length ? t('Edit customer details') : t('Add address')}
                                        </a>
                                    )}
                                </div>
                            )}
                            {canManageCustomers && (
                                <button
                                    type="button"
                                    onClick={() => form.setData({ ...form.data, customer_id: null, new_customer: blankCustomer() })}
                                    className="min-h-11 self-start py-2 text-sm font-bold text-brand"
                                >
                                    + {t('Add a new customer')}
                                </button>
                            )}
                        </>
                    )}
                </Card>

                <Card title={t('Event')}>
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {text('event_date', t('Event date'), { type: 'date' })}
                        {text('event_time', t('Time'), { hint: t('For example 8.00 pm – 12.00 am') })}
                        {text('duration', t('Duration'), { hint: t('For example 4 hours') })}
                        {text('booking_reference', t('Booking reference'))}
                    </div>
                    {text('venue', t('Venue'))}
                </Card>

                <Card title={t('Items')} description={t('Amounts are recalculated by the system when you save.')}>
                    {err.items && (
                        <p role="alert" className="text-sm font-semibold text-bad">
                            {err.items}
                        </p>
                    )}
                    <div className="flex flex-col gap-3 rounded-md border border-line-strong bg-panel p-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="font-bold">{t('Add from your products')}</span>
                            {canManageProducts && (
                                <Link href="/products/create" className="min-h-11 py-2 text-sm font-bold text-brand">
                                    + {t('New product')}
                                </Link>
                            )}
                        </div>
                        {products.length === 0 ? (
                            <p className="text-sm text-muted">
                                {canManageProducts
                                    ? t('No products yet. Set up your packages and add-ons first, then pick them here.')
                                    : t('No products yet. Ask an Admin to set up the packages and add-ons.')}
                            </p>
                        ) : (
                            <>
                                {products.length > 6 && (
                                    <label>
                                        <span className="sr-only">{t('Search products')}</span>
                                        <Input type="search" value={productSearch} onChange={(e) => setProductSearch(e.target.value)} placeholder={t('Search name or SKU')} />
                                    </label>
                                )}
                                <ul className="grid max-h-72 gap-2 overflow-y-auto sm:grid-cols-2">
                                    {matches.map((p) => {
                                        const inDoc = form.data.items.find((l) => l.product_id === p.id);
                                        return (
                                            <li key={p.id}>
                                                <button
                                                    type="button"
                                                    onClick={() => addProduct(p.id)}
                                                    className="flex min-h-14 w-full items-center gap-3 rounded-sm border border-line bg-bg px-3 py-2 text-left hover:border-brand"
                                                >
                                                    <Plus aria-hidden className="size-5 shrink-0 text-brand" />
                                                    <span className="flex min-w-0 grow flex-col">
                                                        <span className="truncate font-bold">{p.name}</span>
                                                        <span className="text-[13px] text-muted">
                                                            RM {p.unitPrice} / {p.unit}
                                                            {inDoc ? ` · ${t('in document: :qty', { qty: inDoc.quantity })}` : ''}
                                                        </span>
                                                    </span>
                                                </button>
                                            </li>
                                        );
                                    })}
                                    {matches.length === 0 && <li className="text-sm text-muted">{t('Nothing matches this search.')}</li>}
                                </ul>
                            </>
                        )}
                    </div>

                    {form.data.items.length === 0 && (
                        <p className="rounded-sm border border-dashed border-control p-4 text-center text-sm text-muted">
                            {t('No items yet. Pick a product above, or add a custom line.')}
                        </p>
                    )}

                    <ol className="flex flex-col gap-3">
                        {form.data.items.map((line, i) => (
                            <li key={i} className="flex flex-col gap-3 rounded-md border border-line bg-bg p-3">
                                <div className="flex items-center gap-2">
                                    <span className="text-sm font-bold text-muted">#{i + 1}</span>
                                    {line.product_id && productById(line.product_id) && (
                                        <span className="truncate text-[13px] text-muted">{t('From product :sku', { sku: productById(line.product_id)!.sku })}</span>
                                    )}
                                    <button
                                        type="button"
                                        onClick={() => form.setData('items', form.data.items.filter((_, x) => x !== i))}
                                        aria-label={t('Remove line :n', { n: i + 1 })}
                                        className="ml-auto inline-flex size-11 items-center justify-center rounded-sm text-bad hover:bg-soft disabled:opacity-30"
                                    >
                                        <Trash2 aria-hidden className="size-5" />
                                    </button>
                                </div>
                                <Field label={t('Description')} error={err[`items.${i}.description`]}>
                                    {(id, d) => <Input id={id} value={line.description} onChange={(e) => setLine(i, { description: e.target.value })} aria-describedby={d} />}
                                </Field>
                                <Field label={t('Details (optional)')}>
                                    {(id) => <Textarea id={id} value={line.details} onChange={(e) => setLine(i, { details: e.target.value })} className="min-h-16" />}
                                </Field>
                                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                    <Field label={t('Quantity')} error={err[`items.${i}.quantity`]}>
                                        {(id, d) => <Input id={id} inputMode="decimal" value={line.quantity} onChange={(e) => setLine(i, { quantity: e.target.value })} aria-describedby={d} />}
                                    </Field>
                                    <Field label={t('Unit')}>
                                        {(id) => <Input id={id} value={line.unit} onChange={(e) => setLine(i, { unit: e.target.value })} placeholder={t('package')} />}
                                    </Field>
                                    <Field label={t('Unit price (RM)')} error={err[`items.${i}.unit_price`]}>
                                        {(id, d) => <Input id={id} inputMode="decimal" value={line.unit_price} onChange={(e) => setLine(i, { unit_price: e.target.value })} aria-describedby={d} />}
                                    </Field>
                                    <div className="flex flex-col gap-1.5">
                                        <span className="text-sm font-bold">{t('Amount')}</span>
                                        <span className="flex min-h-12 items-center justify-end rounded-sm bg-panel-2 px-3 font-semibold">
                                            {amounts[i] === null ? '—' : formatSen(amounts[i]!)}
                                        </span>
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ol>
                    <Button onClick={() => form.setData('items', [...form.data.items, emptyLine()])} className="self-start">
                        <Plus aria-hidden className="size-5" />
                        {t('Add custom line')}
                    </Button>

                    <div className="flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-end">
                        <div className="grid grow gap-3 sm:grid-cols-2">
                            <Field label={t('Discount')}>
                                {(id) => (
                                    <Select id={id} value={form.data.discount_type} onChange={(e) => form.setData('discount_type', e.target.value)}>
                                        <option value="none">{t('No discount')}</option>
                                        <option value="percent">{t('Percentage (%)')}</option>
                                        <option value="amount">{t('Amount (RM)')}</option>
                                    </Select>
                                )}
                            </Field>
                            {form.data.discount_type !== 'none' && (
                                <Field label={form.data.discount_type === 'percent' ? t('Discount (%)') : t('Discount (RM)')} error={err.discount_value}>
                                    {(id, d) => (
                                        <Input id={id} inputMode="decimal" value={form.data.discount_value} onChange={(e) => form.setData('discount_value', e.target.value)} aria-describedby={d} />
                                    )}
                                </Field>
                            )}
                        </div>
                        <dl className="flex min-w-64 flex-col gap-1 rounded-md bg-bg p-3 text-sm">
                            <div className="flex justify-between gap-4">
                                <dt className="text-muted">{t('Subtotal')}</dt>
                                <dd>{formatSen(subtotal)}</dd>
                            </div>
                            {discount > 0n && (
                                <div className="flex justify-between gap-4">
                                    <dt className="text-muted">{t('Discount')}</dt>
                                    <dd>- {formatSen(discount)}</dd>
                                </div>
                            )}
                            <div className="flex justify-between gap-4">
                                <dt className="text-muted">{t('Tax')}</dt>
                                <dd className="text-muted">{t('Not applied')}</dd>
                            </div>
                            <div className="flex justify-between gap-4 border-t border-line pt-1 font-head text-lg font-extrabold">
                                <dt>{t('Total')}</dt>
                                <dd>{formatSen(total < 0n ? 0n : total)}</dd>
                            </div>
                        </dl>
                    </div>
                    <p className="text-[13px] text-muted">{t('Tax is not applied until the tax settings are verified and approved.')}</p>
                </Card>

                {isInvoice && (
                    <Card title={t('Deposit schedule (optional)')} description={t('For example 50% deposit and 50% balance. The amounts must add up to the total.')}>
                        {(form.data.installments ?? []).map((row, i) => (
                            <div key={i} className="grid items-end gap-3 rounded-md border border-line bg-bg p-3 sm:grid-cols-[1fr_10rem_10rem_auto]">
                                <Field label={t('Label')} error={err[`installments.${i}.label`]}>
                                    {(id) => (
                                        <Input
                                            id={id}
                                            value={row.label}
                                            onChange={(e) => form.setData('installments', form.data.installments!.map((r, x) => (x === i ? { ...r, label: e.target.value } : r)))}
                                        />
                                    )}
                                </Field>
                                <Field label={t('Due date')}>
                                    {(id) => (
                                        <Input
                                            id={id}
                                            type="date"
                                            value={row.due_date}
                                            onChange={(e) => form.setData('installments', form.data.installments!.map((r, x) => (x === i ? { ...r, due_date: e.target.value } : r)))}
                                        />
                                    )}
                                </Field>
                                <Field label={t('Amount (RM)')} error={err[`installments.${i}.amount`]}>
                                    {(id) => (
                                        <Input
                                            id={id}
                                            inputMode="decimal"
                                            value={row.amount}
                                            onChange={(e) => form.setData('installments', form.data.installments!.map((r, x) => (x === i ? { ...r, amount: e.target.value } : r)))}
                                        />
                                    )}
                                </Field>
                                <button
                                    type="button"
                                    aria-label={t('Remove')}
                                    onClick={() => form.setData('installments', form.data.installments!.filter((_, x) => x !== i))}
                                    className="inline-flex size-12 items-center justify-center rounded-sm text-bad hover:bg-soft"
                                >
                                    <Trash2 aria-hidden className="size-5" />
                                </button>
                            </div>
                        ))}
                        {err.installments && <p className="text-sm font-semibold text-bad">{err.installments}</p>}
                        <div className="flex flex-wrap gap-2">
                            <Button onClick={() => form.setData('installments', [...(form.data.installments ?? []), { label: '', due_date: '', amount: '' }])}>
                                <Plus aria-hidden className="size-5" />
                                {t('Add payment')}
                            </Button>
                            {(form.data.installments ?? []).length === 0 && total > 0n && (
                                <Button
                                    onClick={() => {
                                        const half = total / 2n;
                                        form.setData('installments', [
                                            { label: t('Deposit 50%'), due_date: '', amount: formatSen(half, false).replace(/,/g, '') },
                                            { label: t('Balance 50%'), due_date: form.data.event_date, amount: formatSen(total - half, false).replace(/,/g, '') },
                                        ]);
                                    }}
                                >
                                    {t('Split 50 / 50')}
                                </Button>
                            )}
                        </div>
                        {(form.data.installments ?? []).length > 0 && installmentSum !== total && (
                            <p className="text-sm font-semibold text-warn">
                                {t('Schedule adds up to :sum but the total is :total.', { sum: formatSen(installmentSum), total: formatSen(total) })}
                            </p>
                        )}
                    </Card>
                )}

                <Card title={t('Dates and notes')}>
                    <div className="grid gap-4 sm:grid-cols-2">
                        {!revising && text('issue_date', t('Issue date'), { type: 'date', hint: t('Leave empty to use the day you issue it.') })}
                        {isInvoice
                            ? text('due_date', t('Payment due date'), { type: 'date', hint: t('Leave empty for :days days after issue.', { days: defaults.paymentTermsDays }) })
                            : text('valid_until', t('Valid until'), { type: 'date', hint: t('Leave empty for :days days after issue.', { days: defaults.quotationValidDays }) })}
                    </div>
                    <Field label={t('Notes for the client')} error={err.notes}>
                        {(id) => <Textarea id={id} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />}
                    </Field>
                    <Field label={t('Terms and conditions')} hint={t('Filled in from company settings. Change them here for this document only.')} error={err.terms}>
                        {(id, d) => <Textarea id={id} value={form.data.terms} onChange={(e) => form.setData('terms', e.target.value)} aria-describedby={d} className="min-h-36" />}
                    </Field>
                    {isInvoice && !defaults.hasBankDetails && (
                        <p className="rounded-sm border border-warn p-3 text-sm font-semibold text-warn">
                            {t('Bank details are not set in company settings, so the invoice will not show where to pay.')}
                        </p>
                    )}
                </Card>

                <div className="sticky bottom-[84px] z-10 flex flex-wrap items-center justify-end gap-3 rounded-md border border-line bg-panel p-3 lg:bottom-4">
                    <span className="hidden grow text-sm text-muted sm:block">
                        {revising ? t('Saving creates revision :rev with the same number.', { rev: revising.nextRevision }) : t('Saved as a draft. You can still change it until you issue it.')}
                    </span>
                    <Link href={document ? `${base}/${document.id}` : base} className="inline-flex min-h-12 items-center rounded-md px-4 font-bold text-brand">
                        {t('Cancel')}
                    </Link>
                    <Button type="submit" variant="primary" disabled={form.processing}>
                        {revising ? t('Save revision') : t('Save draft')}
                    </Button>
                </div>
            </form>
        </>
    );
}

interface ParsedBooking {
    customer: { id: number | null; name: string | null; phone: string | null; email: string | null; isNew: boolean };
    event_date: string | null;
    event_time: string | null;
    duration: string | null;
    venue: string | null;
    notes: string | null;
    items: LineInput[];
    discount_type: string;
    discount_value: string;
    warnings: string[];
}

function csrfToken(): string {
    const match = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='));
    return match ? decodeURIComponent(match.split('=')[1] ?? '') : '';
}

/** Paste a booking form (Name : …, Date : …, TRANSPORT RM200, RM40 OFF) to fill the draft. */
function BookingPaste({ onParsed }: { onParsed: (r: ParsedBooking) => void }) {
    const t = useT();
    const [open, setOpen] = useState(false);
    const [text, setText] = useState('');
    const [busy, setBusy] = useState(false);
    const [result, setResult] = useState<ParsedBooking | null>(null);
    const [error, setError] = useState<string | null>(null);

    const read = async () => {
        setBusy(true);
        setError(null);
        try {
            const response = await fetch('/booking-form/parse', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': csrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ text }),
            });
            if (!response.ok) throw new Error(String(response.status));
            const parsed = (await response.json()) as ParsedBooking;
            setResult(parsed);
            onParsed(parsed);
        } catch {
            setError(t('Could not read the form. Check your connection and try again.'));
        } finally {
            setBusy(false);
        }
    };

    if (!open) {
        return (
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="flex min-h-14 items-center justify-center gap-2 rounded-md border border-dashed border-brand bg-panel px-4 font-bold text-brand hover:bg-soft"
            >
                <ClipboardPaste aria-hidden className="size-5" />
                {t('Paste booking form')}
            </button>
        );
    }

    return (
        <Card title={t('Paste booking form')} description={t('Paste the form from WhatsApp. The fields below are filled in for you to check. Nothing is saved until you press Save draft.')}>
            <Field label={t('Booking form')}>
                {(id) => (
                    <Textarea
                        id={id}
                        value={text}
                        onChange={(e) => setText(e.target.value)}
                        className="min-h-48 font-mono text-[13px]"
                        placeholder={'Name : …\nDate : 19/12/2026\nTime : 11AM - 3PM\nVenue : …\nService : Photobooth\nContact No : 01…\n\nTRANSPORT RM200\nRM40 OFF'}
                    />
                )}
            </Field>
            <div className="flex flex-wrap gap-2">
                <Button variant="primary" onClick={read} disabled={busy || text.trim() === ''}>
                    {busy ? t('Reading…') : t('Fill in the form')}
                </Button>
                <Button onClick={() => setOpen(false)}>{t('Close')}</Button>
            </div>
            {error && (
                <p role="alert" className="text-sm font-semibold text-bad">
                    {error}
                </p>
            )}
            {result && (
                <div aria-live="polite" className="flex flex-col gap-2 rounded-md bg-bg p-3 text-sm">
                    <p className="font-bold text-ok">{t('Filled in. Check everything below before saving.')}</p>
                    {result.warnings.length > 0 && (
                        <ul className="flex flex-col gap-1">
                            {result.warnings.map((w) => (
                                <li key={w} className="flex gap-2 font-semibold text-warn">
                                    <span aria-hidden="true">!</span>
                                    {w}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            )}
        </Card>
    );
}
