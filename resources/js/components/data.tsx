import { Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';
import { useT } from '@/lib/i18n';
import { Badge, Input, Select } from './ui';

const STATUS_TONE: Record<string, 'ok' | 'warn' | 'bad' | 'neutral' | 'brand'> = {
    draft: 'neutral',
    issued: 'brand',
    accepted: 'ok',
    rejected: 'bad',
    expired: 'warn',
    voided: 'bad',
    overdue: 'bad',
};

export function StatusBadge({ status, overdue = false }: { status: string; overdue?: boolean }) {
    const t = useT();
    const key = overdue ? 'overdue' : status;
    return <Badge tone={STATUS_TONE[key] ?? 'neutral'}>{t(`status.${key}`)}</Badge>;
}

interface Paginated<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
}

export type { Paginated };

export function Pagination({ page }: { page: Paginated<unknown> }) {
    const t = useT();
    if (page.last_page <= 1) return null;
    const prev = page.links[0]?.url;
    const next = page.links[page.links.length - 1]?.url;
    const cls = 'inline-flex min-h-11 items-center rounded-sm border border-line-strong bg-panel px-4 font-bold aria-disabled:opacity-40';

    return (
        <nav aria-label={t('Pages')} className="flex items-center justify-between gap-3">
            {prev ? (
                <Link href={prev} preserveScroll className={cls}>
                    {t('Previous')}
                </Link>
            ) : (
                <span aria-disabled="true" className={cls}>
                    {t('Previous')}
                </span>
            )}
            <span className="text-sm text-muted">{t('Page :current of :last', { current: page.current_page, last: page.last_page })}</span>
            {next ? (
                <Link href={next} preserveScroll className={cls}>
                    {t('Next')}
                </Link>
            ) : (
                <span aria-disabled="true" className={cls}>
                    {t('Next')}
                </span>
            )}
        </nav>
    );
}

/** Search box plus optional filter, applied as GET parameters so results can be bookmarked. */
export function FilterBar({
    url,
    q,
    placeholder,
    filterName,
    filterValue,
    filterOptions,
    extra,
}: {
    url: string;
    q: string;
    placeholder: string;
    filterName?: string;
    filterValue?: string;
    filterOptions?: { value: string; label: string }[];
    extra?: ReactNode;
}) {
    const t = useT();
    const [search, setSearch] = useState(q);
    const apply = (params: Record<string, string>) =>
        router.get(url, Object.fromEntries(Object.entries(params).filter(([, v]) => v !== '')), { preserveState: true, replace: true });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        apply({ q: search, ...(filterName ? { [filterName]: filterValue ?? '' } : {}) });
    };

    return (
        <form onSubmit={submit} role="search" className="flex flex-wrap gap-2">
            <label className="relative min-w-0 grow basis-60">
                <span className="sr-only">{t('Search')}</span>
                <Search aria-hidden className="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-muted" />
                <Input type="search" value={search} onChange={(e) => setSearch(e.target.value)} placeholder={placeholder} className="pl-10" />
            </label>
            {filterName && filterOptions && (
                <label className="basis-44">
                    <span className="sr-only">{t('Filter')}</span>
                    <Select value={filterValue ?? ''} onChange={(e) => apply({ q: search, [filterName]: e.target.value })}>
                        {filterOptions.map((o) => (
                            <option key={o.value} value={o.value}>
                                {o.label}
                            </option>
                        ))}
                    </Select>
                </label>
            )}
            {extra}
        </form>
    );
}

export function LinkButton({ href, children, variant = 'primary' }: { href: string; children: ReactNode; variant?: 'primary' | 'secondary' }) {
    return (
        <Link
            href={href}
            className={
                'inline-flex min-h-12 items-center justify-center gap-2 rounded-md px-5 font-bold ' +
                (variant === 'primary' ? 'bg-brand text-on-brand hover:bg-brand-strong' : 'border border-line-strong bg-panel text-ink hover:bg-panel-2')
            }
        >
            {children}
        </Link>
    );
}
