import { Link, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { formatDate } from '@/lib/format';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';
import { FilterBar, LinkButton, Pagination, StatusBadge, type Paginated } from './data';
import { EmptyState, PageHeader } from './ui';

export interface DocumentRow {
    id: number;
    number: string | null;
    status: string;
    overdue: boolean;
    customer: string | null;
    issueDate: string | null;
    eventDate: string | null;
    total: string;
}

export function DocumentIndex({
    type,
    documents,
    filters,
    statuses,
    canCreate,
}: {
    type: 'quotation' | 'invoice';
    documents: Paginated<DocumentRow>;
    filters: { status: string; q: string };
    statuses: string[];
    canCreate: boolean;
}) {
    const t = useT();
    const { locale } = usePage<SharedProps>().props;
    const base = type === 'invoice' ? '/invoices' : '/quotations';
    const title = type === 'invoice' ? t('Invoices') : t('Quotations');

    return (
        <>
            <PageHeader
                title={title}
                actions={
                    canCreate && (
                        <LinkButton href={`${base}/create`}>
                            <Plus aria-hidden className="size-5" />
                            {type === 'invoice' ? t('New invoice') : t('New quotation')}
                        </LinkButton>
                    )
                }
            />
            <FilterBar
                url={base}
                q={filters.q}
                placeholder={t('Search number or customer')}
                filterName="status"
                filterValue={filters.status}
                filterOptions={[{ value: '', label: t('All statuses') }, ...statuses.map((s) => ({ value: s, label: t(`status.${s}`) }))]}
            />

            {documents.data.length === 0 ? (
                <EmptyState title={filters.q || filters.status ? t('Nothing matches this search.') : type === 'invoice' ? t('No invoices yet.') : t('No quotations yet.')}>
                    {canCreate && !filters.q && !filters.status && t('Create the first one with the button above.')}
                </EmptyState>
            ) : (
                <ul className="flex flex-col gap-2">
                    {documents.data.map((doc) => (
                        <li key={doc.id}>
                            <Link href={`${base}/${doc.id}`} className="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-md border border-line bg-panel p-4 hover:border-line-strong">
                                <div className="flex min-w-0 grow basis-56 flex-col">
                                    <span className="font-bold">{doc.number ?? t('Draft')}</span>
                                    <span className="truncate text-[13px] text-muted">{doc.customer}</span>
                                </div>
                                <div className="flex basis-36 flex-col text-[13px] text-muted">
                                    <span>
                                        {t('Event')}: {formatDate(doc.eventDate, locale)}
                                    </span>
                                    <span>
                                        {t('Issued')}: {formatDate(doc.issueDate, locale)}
                                    </span>
                                </div>
                                <span className="basis-32 text-right font-head text-lg font-extrabold">{doc.total}</span>
                                <StatusBadge status={doc.status} overdue={doc.overdue} />
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
            <Pagination page={documents} />
        </>
    );
}
