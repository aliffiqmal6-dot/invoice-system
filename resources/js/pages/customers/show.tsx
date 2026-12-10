import { Link, usePage } from '@inertiajs/react';
import { LinkButton, StatusBadge } from '@/components/data';
import type { DocumentRow } from '@/components/document-index';
import { Card, EmptyState, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

interface Props {
    customer: Record<string, string | boolean | null> & { id: number; address: string[] };
    quotations: DocumentRow[];
    invoices: DocumentRow[];
    can: { update: boolean; createQuotation: boolean; createInvoice: boolean };
}

function DocList({ rows, base, empty }: { rows: DocumentRow[]; base: string; empty: string }) {
    const t = useT();
    const { locale } = usePage<SharedProps>().props;
    if (rows.length === 0) return <EmptyState title={empty} />;
    return (
        <ul className="flex flex-col gap-2">
            {rows.map((d) => (
                <li key={d.id}>
                    <Link href={`${base}/${d.id}`} className="flex flex-wrap items-center gap-3 rounded-sm bg-bg px-3 py-2.5 text-sm">
                        <span className="grow font-bold">{d.number ?? t('Draft')}</span>
                        <span className="text-muted">{formatDate(d.eventDate ?? d.issueDate, locale)}</span>
                        <span className="font-semibold">{d.total}</span>
                        <StatusBadge status={d.status} overdue={d.overdue} />
                    </Link>
                </li>
            ))}
        </ul>
    );
}

export default function CustomerShow({ customer, quotations, invoices, can }: Props) {
    const t = useT();

    return (
        <AppLayout title={String(customer.name)}>
            <PageHeader
                eyebrow={t('Customers')}
                title={String(customer.name)}
                actions={
                    <div className="flex flex-wrap gap-2">
                        {can.update && (
                            <LinkButton href={`/customers/${customer.id}/edit`} variant="secondary">
                                {t('Edit')}
                            </LinkButton>
                        )}
                        {can.createQuotation && <LinkButton href={`/quotations/create?customer=${customer.id}`}>{t('New quotation')}</LinkButton>}
                    </div>
                }
            />
            <div className="flex flex-col gap-4 lg:flex-row lg:items-start">
                <Card title={t('Details')} className="lg:w-[340px] lg:shrink-0">
                    <dl className="flex flex-col gap-2 text-sm">
                        {customer.contact_person && (
                            <div>
                                <dt className="text-muted">{t('Contact person')}</dt>
                                <dd>{customer.contact_person}</dd>
                            </div>
                        )}
                        <div>
                            <dt className="text-muted">{t('Phone')}</dt>
                            <dd>{customer.phone || '-'}</dd>
                        </div>
                        <div>
                            <dt className="text-muted">{t('Email')}</dt>
                            <dd className="break-all">{customer.email || '-'}</dd>
                        </div>
                        <div>
                            <dt className="text-muted">{t('Billing address')}</dt>
                            <dd>{customer.address.length ? customer.address.map((l) => <div key={l}>{l}</div>) : '-'}</dd>
                        </div>
                        {customer.tin && (
                            <div>
                                <dt className="text-muted">TIN</dt>
                                <dd>{customer.tin}</dd>
                            </div>
                        )}
                        {customer.notes && (
                            <div>
                                <dt className="text-muted">{t('Internal notes')}</dt>
                                <dd className="whitespace-pre-line">{customer.notes}</dd>
                            </div>
                        )}
                    </dl>
                </Card>
                <div className="flex min-w-0 grow flex-col gap-4">
                    <Card title={t('Quotations')}>
                        <DocList rows={quotations} base="/quotations" empty={t('No quotations yet.')} />
                    </Card>
                    <Card title={t('Invoices')}>
                        <DocList rows={invoices} base="/invoices" empty={t('No invoices yet.')} />
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
