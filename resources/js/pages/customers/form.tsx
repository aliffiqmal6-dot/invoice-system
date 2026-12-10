import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Card, Field, Input, PageHeader, Select, Textarea } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { useT } from '@/lib/i18n';

type CustomerData = {
    type: string;
    name: string;
    contact_person: string;
    registration_no: string;
    tin: string;
    sst_registration_no: string;
    email: string;
    phone: string;
    address_line1: string;
    address_line2: string;
    postcode: string;
    city: string;
    state: string;
    notes: string;
    is_active: boolean;
    return_to?: string;
};

export default function CustomerForm({ customer }: { customer: (Partial<Record<keyof CustomerData, string | boolean | null>> & { id: number }) | null }) {
    const t = useT();
    const returnTo = typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('return_to') ?? '' : '';
    const initial = Object.fromEntries(
        Object.entries({
            type: 'person', name: '', contact_person: '', registration_no: '', tin: '', sst_registration_no: '', email: '', phone: '',
            address_line1: '', address_line2: '', postcode: '', city: '', state: '', notes: '', is_active: true,
            ...(customer ?? {}),
        }).map(([k, v]) => [k, v ?? '']),
    ) as unknown as CustomerData;
    const form = useForm<CustomerData>({ ...initial, return_to: returnTo });
    const err = form.errors as Record<string, string | undefined>;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (customer) form.put(`/customers/${customer.id}`);
        else form.post('/customers');
    };

    const text = (name: keyof CustomerData, label: string, opts: { type?: string; hint?: string; autoComplete?: string } = {}) => (
        <Field label={label} error={err[name]} hint={opts.hint}>
            {(id, d) => (
                <Input
                    id={id}
                    type={opts.type ?? 'text'}
                    autoComplete={opts.autoComplete ?? 'off'}
                    value={String(form.data[name] ?? '')}
                    onChange={(e) => form.setData(name, e.target.value as never)}
                    aria-describedby={d}
                    aria-invalid={Boolean(err[name])}
                />
            )}
        </Field>
    );

    return (
        <AppLayout title={customer ? t('Edit customer') : t('New customer')}>
            <PageHeader eyebrow={t('Customers')} title={customer ? t('Edit customer') : t('New customer')} />
            <form onSubmit={submit} className="flex max-w-[860px] flex-col gap-4" noValidate>
                <Card title={t('Customer')}>
                    <Field label={t('Type')}>
                        {(id) => (
                            <Select id={id} value={form.data.type} onChange={(e) => form.setData('type', e.target.value)} className="sm:max-w-xs">
                                <option value="person">{t('Individual')}</option>
                                <option value="company">{t('Company / organisation')}</option>
                            </Select>
                        )}
                    </Field>
                    {text('name', form.data.type === 'company' ? t('Company name') : t('Full name'))}
                    {form.data.type === 'company' && text('contact_person', t('Contact person'))}
                    <div className="grid gap-4 sm:grid-cols-2">
                        {text('phone', t('Phone'), { type: 'tel', hint: t('Used for the WhatsApp link.') })}
                        {text('email', t('Email'), { type: 'email' })}
                    </div>
                </Card>
                <Card title={t('Billing address')}>
                    {text('address_line1', t('Address line 1'))}
                    {text('address_line2', t('Address line 2'))}
                    <div className="grid gap-4 sm:grid-cols-3">
                        {text('postcode', t('Postcode'))}
                        {text('city', t('City'))}
                        {text('state', t('State'))}
                    </div>
                </Card>
                <Card title={t('Registration and tax (optional)')} description={t('Leave a field empty until you have the official number. Nothing is filled in for you.')}>
                    <div className="grid gap-4 sm:grid-cols-3">
                        {text('registration_no', form.data.type === 'company' ? t('SSM / registration no.') : t('IC / passport no.'))}
                        {text('tin', t('Tax identification no. (TIN)'))}
                        {text('sst_registration_no', t('SST registration no.'))}
                    </div>
                </Card>
                <Card title={t('Notes')}>
                    <Field label={t('Internal notes')} hint={t('Not printed on documents.')}>
                        {(id, d) => <Textarea id={id} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} aria-describedby={d} />}
                    </Field>
                    {customer && (
                        <label className="flex min-h-11 items-center gap-3 text-sm">
                            <input type="checkbox" className="size-5 accent-brand" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} />
                            {t('Active (shown when creating documents)')}
                        </label>
                    )}
                </Card>
                <div className="flex justify-end gap-3">
                    <Link href={customer ? `/customers/${customer.id}` : '/customers'} className="inline-flex min-h-12 items-center px-4 font-bold text-brand">
                        {t('Cancel')}
                    </Link>
                    <Button type="submit" variant="primary" disabled={form.processing}>
                        {t('Save')}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
