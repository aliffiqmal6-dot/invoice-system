import { Link, usePage } from '@inertiajs/react';
import { Card, EmptyState, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

interface Props {
    setup: { missing: string[]; canEdit: boolean };
}

export default function Dashboard({ setup }: Props) {
    const t = useT();
    const { auth } = usePage<SharedProps>().props;

    return (
        <AppLayout title={t('Home')}>
            <PageHeader eyebrow={auth.company?.name} title={t('Hello, :name', { name: auth.user?.name ?? '' })} />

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

            <EmptyState title={t('No sales data yet')}>
                {t('Quotations, invoices and payments will appear here once those modules are switched on in the next phases.')}
            </EmptyState>
        </AppLayout>
    );
}
