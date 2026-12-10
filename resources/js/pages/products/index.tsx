import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { FilterBar, LinkButton, Pagination, type Paginated } from '@/components/data';
import { Badge, EmptyState, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { useT } from '@/lib/i18n';

interface Row {
    id: number;
    sku: string;
    name: string;
    description: string | null;
    category: string;
    unit: string;
    price: string;
    isActive: boolean;
}

export default function Products({
    products,
    filters,
    categories,
    canManage,
}: {
    products: Paginated<Row>;
    filters: { q: string; category: string };
    categories: string[];
    canManage: boolean;
}) {
    const t = useT();

    return (
        <AppLayout title={t('Products & packages')}>
            <PageHeader
                title={t('Products & packages')}
                actions={
                    canManage && (
                        <LinkButton href="/products/create">
                            <Plus aria-hidden className="size-5" />
                            {t('New product')}
                        </LinkButton>
                    )
                }
            />
            <FilterBar
                url="/products"
                q={filters.q}
                placeholder={t('Search name or SKU')}
                filterName="category"
                filterValue={filters.category}
                filterOptions={[{ value: '', label: t('All categories') }, ...categories.map((c) => ({ value: c, label: t(`category.${c}`) }))]}
            />
            {products.data.length === 0 ? (
                <EmptyState title={filters.q || filters.category ? t('Nothing matches this search.') : t('No products yet.')}>
                    {canManage && t('Add your packages (Photobooth, 360 Booth, AI Booth) and add-ons so they can be picked when creating documents.')}
                </EmptyState>
            ) : (
                <ul className="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                    {products.data.map((p) => {
                        const body = (
                            <>
                                <div className="flex items-start justify-between gap-2">
                                    <span className="font-bold">{p.name}</span>
                                    <span className="font-head font-extrabold whitespace-nowrap">{p.price}</span>
                                </div>
                                <span className="text-[13px] text-muted">
                                    {p.sku} · {t(`category.${p.category}`)} · {t('per :unit', { unit: p.unit })}
                                </span>
                                {p.description && <span className="line-clamp-2 text-[13px] text-muted">{p.description}</span>}
                                {!p.isActive && (
                                    <span>
                                        <Badge>{t('Inactive')}</Badge>
                                    </span>
                                )}
                            </>
                        );
                        return (
                            <li key={p.id}>
                                {canManage ? (
                                    <Link href={`/products/${p.id}/edit`} className="flex h-full flex-col gap-1 rounded-md border border-line bg-panel p-4 hover:border-line-strong">
                                        {body}
                                    </Link>
                                ) : (
                                    <div className="flex h-full flex-col gap-1 rounded-md border border-line bg-panel p-4">{body}</div>
                                )}
                            </li>
                        );
                    })}
                </ul>
            )}
            <Pagination page={products} />
        </AppLayout>
    );
}
