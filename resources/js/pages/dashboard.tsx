import { Link, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { LinkButton } from '@/components/data';
import { Card, EmptyState, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

interface Props {
    setup: { missing: string[]; canEdit: boolean };
    summary: { invoicedThisMonth: string; invoicesIssuedThisMonth: number; quotationsAwaiting: number; drafts: number; overdue: number } | null;
    upcoming: { id: number; number: string; customer: string; eventDate: string; venue: string | null; total: string }[];
}

export default function Dashboard({ setup, summary, upcoming }: Props) {
    const t = useT();
    const { auth, can, locale } = usePage<SharedProps>().props;

    return (
        <AppLayout title={t('Home')}>
            <PageHeader
                eyebrow={auth.company?.name}
                title={t('Hello, :name', { name: auth.user?.name ?? '' })}
                actions={
                    <div className="flex flex-wrap gap-2">
                        {can.viewQuotations && (
                            <LinkButton href="/quotations/create" variant="secondary">
                                {t('New quotation')}
                            </LinkButton>
                        )}
                        {can.viewInvoices && (
                            <LinkButton href="/invoices/create">
                                <Plus aria-hidden className="size-5" />
                                {t('New invoice')}
                            </LinkButton>
                        )}
                    </div>
                }
            />

            {summary && (
                <section aria-label={t('This month')} className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <div className="flex flex-col gap-1 rounded-md border border-line bg-panel p-4">
                        <span className="text-[13px] font-bold text-muted">{t('Invoiced this month')}</span>
                        <span className="font-head text-xl font-extrabold sm:text-2xl">{summary.invoicedThisMonth}</span>
                        <span className="text-[13px] text-muted">{t(':count invoices issued', { count: summary.invoicesIssuedThisMonth })}</span>
                    </div>
                    <Link href="/quotations?status=issued" className="flex flex-col gap-1 rounded-md border border-line bg-panel p-4 hover:border-line-strong">
                        <span className="text-[13px] font-bold text-muted">{t('Quotations awaiting reply')}</span>
                        <span className="font-head text-xl font-extrabold sm:text-2xl">{summary.quotationsAwaiting}</span>
                    </Link>
                    <div className="flex flex-col gap-1 rounded-md border border-line bg-panel p-4">
                        <span className="text-[13px] font-bold text-muted">{t('Drafts')}</span>
                        <span className="font-head text-xl font-extrabold sm:text-2xl">{summary.drafts}</span>
                    </div>
                    <Link href="/invoices?status=issued" className="flex flex-col gap-1 rounded-md border border-line bg-panel p-4 hover:border-line-strong">
                        <span className="text-[13px] font-bold text-muted">{t('Past due date')}</span>
                        <span className={'font-head text-xl font-extrabold sm:text-2xl ' + (summary.overdue > 0 ? 'text-bad' : '')}>{summary.overdue}</span>
                    </Link>
                </section>
            )}

            {setup.missing.length > 0 && (
                <Card title={t('Finish setting up your business')} description={t('These details appear on quotations, invoices and receipts.')}>
                    <ul className="flex flex-col gap-2">
                        {setup.missing.map((field) => (
                            <li key={field} className="flex items-center gap-3 rounded-sm bg-bg px-3 py-2.5 text-sm">
                                <span aria-hidden="true" className="size-2 rounded-full bg-warn" />
                                {t(`field.${field}`)}
                            </li>
                        ))}
                    </ul>
                    {setup.canEdit ? (
                        <Link
                            href="/settings/company"
                            className="inline-flex min-h-12 items-center justify-center self-start rounded-md bg-brand px-5 font-bold text-on-brand hover:bg-brand-strong"
                        >
                            {t('Complete business details')}
                        </Link>
                    ) : (
                        <p className="text-sm text-muted">{t('Ask an Admin to complete these details.')}</p>
                    )}
                </Card>
            )}

            {summary && (
                <Card title={t('Upcoming events')}>
                    {upcoming.length === 0 ? (
                        <EmptyState title={t('No issued invoices with an event in the next 45 days.')} />
                    ) : (
                        <ul className="flex flex-col gap-2">
                            {upcoming.map((e) => (
                                <li key={e.id}>
                                    <Link href={`/invoices/${e.id}`} className="flex flex-wrap items-center gap-3 rounded-sm bg-bg px-3 py-2.5">
                                        <span className="w-28 font-head font-extrabold text-brand">{formatDate(e.eventDate, locale)}</span>
                                        <span className="flex min-w-0 grow flex-col">
                                            <span className="font-bold">{e.customer}</span>
                                            <span className="text-[13px] text-muted">{[e.number, e.venue].filter(Boolean).join(' · ')}</span>
                                        </span>
                                        <span className="font-semibold">{e.total}</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                    <p className="text-[13px] text-muted">{t('Payments and collections are added in the next phase.')}</p>
                </Card>
            )}
        </AppLayout>
    );
}
