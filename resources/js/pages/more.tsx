import { Link, usePage } from '@inertiajs/react';
import { Building2, ChevronRight, Package, UserRound } from 'lucide-react';
import { PageHeader } from '@/components/ui';
import AppLayout, { LogoutButton } from '@/layouts/app-layout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

/** Mobile "More" menu: everything that does not fit in the bottom bar. */
export default function More() {
    const t = useT();
    const { can } = usePage<SharedProps>().props;
    const items = [
        ...(can.viewProducts ? [{ href: '/products', label: t('Products & packages'), icon: Package }] : []),
        ...(can.manageSettings || can.manageUsers
            ? [{ href: can.manageSettings ? '/settings/company' : '/settings/users', label: t('Business'), icon: Building2 }]
            : []),
        { href: '/settings/profile', label: t('My account'), icon: UserRound },
    ];

    return (
        <AppLayout title={t('More')}>
            <PageHeader title={t('More')} />
            <ul className="flex flex-col gap-2">
                {items.map((item) => (
                    <li key={item.href}>
                        <Link href={item.href} className="flex min-h-14 items-center gap-3 rounded-md border border-line bg-panel px-4 font-bold">
                            <item.icon aria-hidden className="size-5 text-brand" />
                            <span className="grow">{item.label}</span>
                            <ChevronRight aria-hidden className="size-5 text-muted" />
                        </Link>
                    </li>
                ))}
            </ul>
            <LogoutButton className="self-start border border-line-strong bg-panel" />
        </AppLayout>
    );
}
