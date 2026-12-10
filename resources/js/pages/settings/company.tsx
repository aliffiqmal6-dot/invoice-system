import { router, useForm, usePage } from '@inertiajs/react';
import { useRef, useState, type FormEvent } from 'react';
import { Button, Card, Field, Input, PageHeader, Select, Textarea } from '@/components/ui';
import AppLayout, { SettingsTabs } from '@/layouts/app-layout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

type CompanyForm = {
    legal_name: string;
    trading_name: string;
    ssm_registration_no: string;
    tin: string;
    sst_registration_no: string;
    address_line1: string;
    address_line2: string;
    postcode: string;
    city: string;
    state: string;
    phone: string;
    email: string;
    website: string;
    bank_name: string;
    bank_account_name: string;
    bank_account_no: string;
    default_locale: string;
    fiscal_year_start_month: number;
    default_payment_terms_days: number;
    quotation_terms: string;
    invoice_terms: string;
};

const MONTHS_MS = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
const MONTHS_EN = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

export function useBusinessTabs() {
    const t = useT();
    const { can } = usePage<SharedProps>().props;
    return [
        ...(can.manageSettings ? [{ label: t('Company'), href: '/settings/company' }] : []),
        ...(can.manageUsers ? [{ label: t('Users'), href: '/settings/users' }] : []),
    ];
}

export default function CompanySettings({
    company,
    locales,
    logo,
}: {
    company: Partial<Record<keyof CompanyForm, string | number | null>>;
    locales: Record<string, string>;
    logo: { url: string } | null;
}) {
    const t = useT();
    const { locale } = usePage<SharedProps>().props;
    const tabs = useBusinessTabs();
    const months = locale === 'en' ? MONTHS_EN : MONTHS_MS;

    const initial = Object.fromEntries(Object.entries(company).map(([k, v]) => [k, v ?? ''])) as unknown as CompanyForm;
    const form = useForm<CompanyForm>(initial);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put('/settings/company', { preserveScroll: true });
    };

    const text = (name: keyof CompanyForm, label: string, options: { hint?: string; type?: string; autoComplete?: string; inputMode?: 'numeric' | 'tel' | 'email' } = {}) => (
        <Field label={label} error={form.errors[name]} hint={options.hint}>
            {(id, describedBy) => (
                <Input
                    id={id}
                    type={options.type ?? 'text'}
                    autoComplete={options.autoComplete ?? 'off'}
                    inputMode={options.inputMode}
                    value={String(form.data[name] ?? '')}
                    onChange={(e) => form.setData(name, e.target.value as never)}
                    aria-invalid={Boolean(form.errors[name])}
                    aria-describedby={describedBy}
                />
            )}
        </Field>
    );

    return (
        <AppLayout title={t('Company')}>
            <PageHeader eyebrow={t('Business')} title={t('Company')} />
            <SettingsTabs tabs={tabs} />

            <LogoCard logo={logo} />

            <form onSubmit={submit} className="flex max-w-[860px] flex-col gap-4" noValidate>
                <Card title={t('Legal details')} description={t('Leave a field empty until you have the official number. Nothing is filled in for you.')}>
                    {text('legal_name', t('Registered business name'))}
                    {text('trading_name', t('Trading name (optional)'))}
                    <div className="grid gap-4 sm:grid-cols-3">
                        {text('ssm_registration_no', t('SSM registration no.'))}
                        {text('tin', t('Tax identification no. (TIN)'))}
                        {text('sst_registration_no', t('SST registration no.'), { hint: t('Only if registered.') })}
                    </div>
                </Card>

                <Card title={t('Address and contact')}>
                    {text('address_line1', t('Address line 1'), { autoComplete: 'address-line1' })}
                    {text('address_line2', t('Address line 2'), { autoComplete: 'address-line2' })}
                    <div className="grid gap-4 sm:grid-cols-3">
                        {text('postcode', t('Postcode'), { inputMode: 'numeric', autoComplete: 'postal-code' })}
                        {text('city', t('City'), { autoComplete: 'address-level2' })}
                        {text('state', t('State'), { autoComplete: 'address-level1' })}
                    </div>
                    <div className="grid gap-4 sm:grid-cols-3">
                        {text('phone', t('Phone'), { type: 'tel', inputMode: 'tel', autoComplete: 'tel' })}
                        {text('email', t('Email'), { type: 'email', autoComplete: 'email' })}
                        {text('website', t('Website'), { type: 'url' })}
                    </div>
                </Card>

                <Card title={t('Bank details for payment')} description={t('Printed on invoices. Only Admin and Accounts can see this.')}>
                    <div className="grid gap-4 sm:grid-cols-3">
                        {text('bank_name', t('Bank'))}
                        {text('bank_account_name', t('Account name'))}
                        {text('bank_account_no', t('Account no.'), { inputMode: 'numeric' })}
                    </div>
                </Card>

                <Card title={t('Defaults')}>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field label={t('Document language')} error={form.errors.default_locale}>
                            {(id) => (
                                <Select id={id} value={form.data.default_locale} onChange={(e) => form.setData('default_locale', e.target.value)}>
                                    {Object.entries(locales).map(([code, name]) => (
                                        <option key={code} value={code}>
                                            {name}
                                        </option>
                                    ))}
                                </Select>
                            )}
                        </Field>
                        <Field label={t('Financial year starts')} error={form.errors.fiscal_year_start_month}>
                            {(id) => (
                                <Select
                                    id={id}
                                    value={form.data.fiscal_year_start_month}
                                    onChange={(e) => form.setData('fiscal_year_start_month', Number(e.target.value))}
                                >
                                    {months.map((name, i) => (
                                        <option key={name} value={i + 1}>
                                            {name}
                                        </option>
                                    ))}
                                </Select>
                            )}
                        </Field>
                        <Field label={t('Payment terms (days)')} error={form.errors.default_payment_terms_days}>
                            {(id, describedBy) => (
                                <Input
                                    id={id}
                                    type="number"
                                    min={0}
                                    max={365}
                                    inputMode="numeric"
                                    value={form.data.default_payment_terms_days}
                                    onChange={(e) => form.setData('default_payment_terms_days', Number(e.target.value))}
                                    aria-describedby={describedBy}
                                />
                            )}
                        </Field>
                    </div>
                </Card>

                <Card title={t('Terms and conditions')} description={t('Write your own. They are filled in on every new quotation or invoice, and you can still change them on each document before issuing.')}>
                    <Field label={t('Quotation terms')} error={form.errors.quotation_terms}>
                        {(id) => <Textarea id={id} value={form.data.quotation_terms} onChange={(e) => form.setData('quotation_terms', e.target.value)} className="min-h-40" />}
                    </Field>
                    <Field label={t('Invoice terms')} error={form.errors.invoice_terms}>
                        {(id) => <Textarea id={id} value={form.data.invoice_terms} onChange={(e) => form.setData('invoice_terms', e.target.value)} className="min-h-40" />}
                    </Field>
                </Card>

                <div className="sticky bottom-[84px] z-10 flex items-center justify-end gap-3 rounded-md border border-line bg-panel p-3 lg:bottom-4">
                    <span className="grow text-sm text-muted" aria-live="polite">
                        {form.isDirty ? t('Unsaved changes') : t('All changes saved')}
                    </span>
                    <Button type="submit" variant="primary" disabled={form.processing || !form.isDirty}>
                        {t('Save')}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}

function LogoCard({ logo }: { logo: { url: string } | null }) {
    const t = useT();
    const input = useRef<HTMLInputElement>(null);
    const form = useForm<{ logo: File | null }>({ logo: null });
    const [preview, setPreview] = useState<string | null>(null);

    const choose = (file: File | null) => {
        form.setData('logo', file);
        setPreview(file ? URL.createObjectURL(file) : null);
    };

    const upload = (e: FormEvent) => {
        e.preventDefault();
        form.post('/settings/company/logo', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                choose(null);
                if (input.current) input.current.value = '';
            },
        });
    };

    const shown = preview ?? logo?.url ?? null;

    return (
        <Card title={t('Company logo')} description={t('Shown at the top left of quotations and invoices. PNG or JPG, up to 1 MB. A transparent PNG looks best.')} className="max-w-[860px]">
            <div className="flex flex-wrap items-center gap-4">
                <div className="flex h-24 w-56 items-center justify-center rounded-sm border border-line bg-white p-2">
                    {shown ? <img src={shown} alt={t('Company logo')} className="max-h-full max-w-full object-contain" /> : <span className="text-sm text-muted">{t('No logo yet')}</span>}
                </div>
                <form onSubmit={upload} className="flex flex-col gap-2">
                    <label className="text-sm font-bold" htmlFor="logo-file">
                        {t('Choose image')}
                    </label>
                    <input
                        ref={input}
                        id="logo-file"
                        type="file"
                        accept="image/png,image/jpeg"
                        onChange={(e) => choose(e.target.files?.[0] ?? null)}
                        className="text-sm file:mr-3 file:min-h-11 file:rounded-sm file:border file:border-line-strong file:bg-panel file:px-4 file:font-bold"
                    />
                    {form.errors.logo && (
                        <p role="alert" className="text-[13px] font-semibold text-bad">
                            {form.errors.logo}
                        </p>
                    )}
                    <div className="flex gap-2">
                        <Button type="submit" variant="primary" disabled={!form.data.logo || form.processing}>
                            {t('Upload logo')}
                        </Button>
                        {logo && !preview && (
                            <Button variant="danger" onClick={() => router.delete('/settings/company/logo', { preserveScroll: true })}>
                                {t('Remove')}
                            </Button>
                        )}
                    </div>
                </form>
            </div>
        </Card>
    );
}
