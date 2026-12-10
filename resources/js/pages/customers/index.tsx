import { Link, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { FilterBar, LinkButton, Pagination, type Paginated } from '@/components/data';
import { Badge, EmptyState, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { useT } from '@/lib/i18n';

interface Row {
    id: number;
    name: string;
    type: string;
    email: string | null;
    phone: string | null;
    isActive: boolean;
    quotations: number;
    invoices: number;
}

export default function Customers({ customers, filters, canCreate }: { customers: Paginated<Row>; filters: { q: string; inactive: boolean }; canCreate: boolean }) {
    const t = useT();

    return (
        <AppLayout title={t('Customers')}>
            <PageHeader
                title={t('Customers')}
                actions={
                    canCreate && (
                        <LinkButton href="/customers/create">
                            <Plus aria-hidden className="size-5" />
                            {t('New customer')}
                        </LinkButton>
                    )
                }
            />
            <FilterBar
                url="/customers"
                q={filters.q}
                placeholder={t('Search name, email or phone')}
                extra={
                    <label className="flex min-h-12 items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            className="size-5 accent-brand"
                            checked={filters.inactive}
                            onChange={(e) => router.get('/customers', { q: filters.q || undefined, inactive: e.target.checked ? 1 : undefined }, { preserveState: true })}
                        />
                        {t('Show inactive')}
                    </label>
                }
            />
            {customers.data.length === 0 ? (
                <EmptyState title={filters.q ? t('Nothing matches this search.') : t('No customers yet.')} />
            ) : (
                <ul className="flex flex-col gap-2">
                    {customers.data.map((c) => (
                        <li key={c.id}>
                            <Link href={`/customers/${c.id}`} className="flex flex-wrap items-center gap-3 rounded-md border border-line bg-panel p-4 hover:border-line-strong">
                                <div className="flex min-w-0 grow basis-56 flex-col">
                                    <span className="font-bold">{c.name}</span>
                                    <span className="truncate text-[13px] text-muted">{[c.phone, c.email].filter(Boolean).join(' · ') || '-'}</span>
                                </div>
                                <span className="text-[13px] text-muted">{t(':q quotations · :i invoices', { q: c.quotations, i: c.invoices })}</span>
                                {!c.isActive && <Badge>{t('Inactive')}</Badge>}
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
            <Pagination page={customers} />
        </AppLayout>
    );
}
