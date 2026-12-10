import { Head, useForm, usePage } from '@inertiajs/react';
import { Download } from 'lucide-react';
import type { FormEvent } from 'react';
import { Button, Field, Input } from '@/components/ui';
import { formatDate, formatDateTime } from '@/lib/format';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

interface Props {
    token: string;
    document: {
        type: 'quotation' | 'invoice';
        number: string;
        company: string;
        customer: string;
        issueDate: string | null;
        validUntil: string | null;
        dueDate: string | null;
        eventDate: string | null;
        venue: string | null;
        total: string;
        status: string;
        acceptedName: string | null;
    };
    canAccept: boolean;
    linkExpiresAt: string;
}

/** The page a client sees from a shared link. Shows only the frozen, issued document. */
export default function PublicDocument({ token, document: doc, canAccept, linkExpiresAt }: Props) {
    const t = useT();
    const { flash, locale } = usePage<SharedProps>().props;
    const form = useForm({ name: '', agree: false });
    const isInvoice = doc.type === 'invoice';
    const typeLabel = isInvoice ? t('Invoice') : t('Quotation');

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(`/d/${token}/accept`, { preserveScroll: true });
    };

    return (
        <>
            <Head title={`${typeLabel} ${doc.number}`} />
            <div className="min-h-dvh bg-bg">
                <header className="bg-brand px-4 py-5 text-on-brand">
                    <div className="mx-auto max-w-xl">
                        <p className="text-sm opacity-90">{doc.company}</p>
                        <h1 className="text-2xl font-extrabold">
                            {typeLabel} {doc.number}
                        </h1>
                    </div>
                </header>
                <main className="mx-auto flex max-w-xl flex-col gap-4 px-4 py-6">
                    {flash.success && (
                        <p role="status" className="rounded-md bg-ok p-4 font-semibold text-white">
                            {flash.success}
                        </p>
                    )}
                    <section className="flex flex-col gap-3 rounded-md border border-line bg-panel p-5">
                        <dl className="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt className="text-muted">{t('To')}</dt>
                                <dd className="font-bold">{doc.customer}</dd>
                            </div>
                            <div>
                                <dt className="text-muted">{t('Date')}</dt>
                                <dd>{formatDate(doc.issueDate, locale)}</dd>
                            </div>
                            {doc.eventDate && (
                                <div>
                                    <dt className="text-muted">{t('Event date')}</dt>
                                    <dd>{formatDate(doc.eventDate, locale)}</dd>
                                </div>
                            )}
                            {doc.venue && (
                                <div>
                                    <dt className="text-muted">{t('Venue')}</dt>
                                    <dd>{doc.venue}</dd>
                                </div>
                            )}
                            <div>
                                <dt className="text-muted">{isInvoice ? t('Payment due') : t('Valid until')}</dt>
                                <dd>{formatDate(isInvoice ? doc.dueDate : doc.validUntil, locale)}</dd>
                            </div>
                            <div>
                                <dt className="text-muted">{t('Total')}</dt>
                                <dd className="font-head text-xl font-extrabold">{doc.total}</dd>
                            </div>
                        </dl>
                        <a
                            href={`/d/${token}/pdf`}
                            className="inline-flex min-h-12 items-center justify-center gap-2 rounded-md bg-brand px-5 font-bold text-on-brand"
                        >
                            <Download aria-hidden className="size-5" />
                            {t('Open PDF')}
                        </a>
                    </section>

                    {doc.status === 'accepted' && (
                        <p className="rounded-md border border-ok bg-panel p-4 text-sm font-semibold text-ok">
                            {doc.acceptedName ? t('Accepted by :name.', { name: doc.acceptedName }) : t('This quotation has been accepted.')}
                        </p>
                    )}
                    {doc.status === 'expired' && (
                        <p className="rounded-md border border-warn bg-panel p-4 text-sm font-semibold text-warn">
                            {t('This quotation has expired. Please contact :company for an updated one.', { company: doc.company })}
                        </p>
                    )}

                    {canAccept && (
                        <form onSubmit={submit} className="flex flex-col gap-3 rounded-md border border-line bg-panel p-5" noValidate>
                            <h2 className="text-lg font-extrabold">{t('Accept this quotation')}</h2>
                            <Field label={t('Your full name')} error={form.errors.name}>
                                {(id, d) => <Input id={id} autoComplete="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} aria-describedby={d} />}
                            </Field>
                            <label className="flex items-start gap-3 text-sm">
                                <input type="checkbox" className="mt-0.5 size-5 shrink-0 accent-brand" checked={form.data.agree} onChange={(e) => form.setData('agree', e.target.checked)} />
                                <span>{t('I accept quotation :number for :total and its terms.', { number: doc.number, total: doc.total })}</span>
                            </label>
                            {form.errors.agree && <p className="text-sm font-semibold text-bad">{form.errors.agree}</p>}
                            {(form.errors as Record<string, string>).status && <p className="text-sm font-semibold text-bad">{(form.errors as Record<string, string>).status}</p>}
                            <Button type="submit" variant="primary" disabled={form.processing || !form.data.agree || form.data.name.trim().length < 2}>
                                {t('Accept quotation')}
                            </Button>
                            <p className="text-[13px] text-muted">{t('Your name, the time and your device details are recorded as proof of acceptance.')}</p>
                        </form>
                    )}

                    <p className="text-center text-[13px] text-muted">{t('This link expires :date.', { date: formatDateTime(linkExpiresAt, locale) })}</p>
                </main>
            </div>
        </>
    );
}
