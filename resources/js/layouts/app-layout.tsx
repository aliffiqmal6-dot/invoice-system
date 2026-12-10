import { Head, Link, router, usePage } from '@inertiajs/react';
import clsx from 'clsx';
import { Building2, FileText, House, LogOut, Menu, Package, ReceiptText, Settings, UserRound, Users } from 'lucide-react';
import type { ComponentType, ReactNode } from 'react';
import { Flash } from '@/components/flash';
import { OfflineBanner, OnlineBadge } from '@/components/online-status';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

interface NavItem {
    label: string;
    href: string;
    icon: ComponentType<{ className?: string; 'aria-hidden'?: boolean }>;
    match: (url: string) => boolean;
}

/**
 * Only modules that work, and that this user may open, are listed. Payments, banking and
 * reports are added in the phase that builds them, so there are no dead links.
 */
function useNavItems(): { desktop: NavItem[]; mobile: NavItem[] } {
    const t = useT();
    const { can } = usePage<SharedProps>().props;

    const home: NavItem = { label: t('Home'), href: '/', icon: House, match: (url) => url === '/' };
    const quotations: NavItem = { label: t('Quotations'), href: '/quotations', icon: FileText, match: (url) => url.startsWith('/quotations') };
    const invoices: NavItem = { label: t('Invoices'), href: '/invoices', icon: ReceiptText, match: (url) => url.startsWith('/invoices') };
    const customers: NavItem = { label: t('Customers'), href: '/customers', icon: Users, match: (url) => url.startsWith('/customers') };
    const products: NavItem = { label: t('Products & packages'), href: '/products', icon: Package, match: (url) => url.startsWith('/products') };
    const business: NavItem = {
        label: t('Business'),
        href: can.manageSettings ? '/settings/company' : '/settings/users',
        icon: Building2,
        match: (url) => url.startsWith('/settings/company') || url.startsWith('/settings/users'),
    };
    const account: NavItem = {
        label: t('My account'),
        href: '/settings/profile',
        icon: UserRound,
        match: (url) => url.startsWith('/settings/profile') || url.startsWith('/settings/security'),
    };
    const more: NavItem = {
        label: t('More'),
        href: '/more',
        icon: Menu,
        match: (url) => ['/more', '/products', '/settings'].some((p) => url.startsWith(p)),
    };

    const desktop = [
        home,
        ...(can.viewQuotations ? [quotations] : []),
        ...(can.viewInvoices ? [invoices] : []),
        ...(can.viewCustomers ? [customers] : []),
        ...(can.viewProducts ? [products] : []),
        ...(can.manageSettings || can.manageUsers ? [business] : []),
        account,
    ];
    const mobile = [
        home,
        ...(can.viewQuotations ? [quotations] : []),
        ...(can.viewInvoices ? [invoices] : []),
        ...(can.viewCustomers ? [customers] : []),
        more,
    ];

    return { desktop, mobile };
}

export default function AppLayout({ title, children }: { title: string; children: ReactNode }) {
    const t = useT();
    const { auth, url } = { ...usePage<SharedProps>().props, url: usePage().url };
    const { desktop: items, mobile: mobileItems } = useNavItems();
    const path = url.split('?')[0] ?? '/';

    return (
        <>
            <Head title={title} />
            <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-sm focus:bg-panel focus:p-3">
                {t('Skip to content')}
            </a>
            <OfflineBanner />
            <div className="flex min-h-dvh">
                {/* Desktop sidebar (1024 px and up) */}
                <aside className="sticky top-0 hidden h-dvh w-60 shrink-0 flex-col gap-6 border-r border-line bg-panel px-4 py-5 lg:flex">
                    <Brand company={auth.company?.name} />
                    <nav aria-label={t('Main menu')} className="flex flex-col gap-0.5">
                        {items.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                aria-current={item.match(path) ? 'page' : undefined}
                                className="flex min-h-11 items-center gap-3 rounded-sm px-3.5 font-semibold text-ink hover:bg-panel-2 aria-[current=page]:bg-soft aria-[current=page]:font-bold aria-[current=page]:text-brand"
                            >
                                <item.icon className="size-5" aria-hidden />
                                {item.label}
                            </Link>
                        ))}
                    </nav>
                    <div className="mt-auto flex flex-col gap-2">
                        <UserCard name={auth.user?.name ?? ''} role={auth.user?.role ?? null} />
                        <LogoutButton />
                    </div>
                </aside>

                <div className="flex min-w-0 grow flex-col">
                    {/* Mobile top bar */}
                    <header className="flex h-15 items-center gap-3 border-b border-line bg-panel px-4 lg:hidden">
                        <Brand company={auth.company?.name} compact />
                        <OnlineBadge />
                    </header>

                    <main id="main" className="mx-auto flex w-full max-w-[1240px] grow flex-col gap-6 px-4 pt-5 pb-28 sm:px-6 lg:pb-10">
                        {children}
                    </main>
                </div>
            </div>

            {/* Mobile bottom navigation (below 1024 px) */}
            <nav
                aria-label={t('Main menu')}
                className="fixed inset-x-0 bottom-0 z-40 flex h-[76px] items-stretch border-t border-line bg-panel px-2 pb-3 lg:hidden"
            >
                {mobileItems.map((item) => (
                    <Link
                        key={item.href}
                        href={item.href}
                        aria-current={item.match(path) ? 'page' : undefined}
                        className="flex min-h-14 flex-1 flex-col items-center justify-center gap-0.5 text-[11px] font-bold text-muted aria-[current=page]:text-brand"
                    >
                        <item.icon className="size-[22px]" aria-hidden />
                        {item.label}
                    </Link>
                ))}
            </nav>
            <Flash />
        </>
    );
}

function Brand({ company, compact = false }: { company?: string; compact?: boolean }) {
    return (
        <div className={clsx('flex min-w-0 items-center gap-2.5', compact ? 'grow' : 'px-1.5')}>
            <div aria-hidden="true" className="flex size-10 shrink-0 items-center justify-center rounded-sm bg-brand font-head text-lg font-extrabold text-on-brand">
                K
            </div>
            <div className="flex min-w-0 flex-col">
                <span className="font-head text-[17px] leading-5 font-extrabold tracking-[0.5px]">KOTAKFLASH</span>
                {company && !compact && <span className="truncate text-xs text-muted">{company}</span>}
            </div>
        </div>
    );
}

function UserCard({ name, role }: { name: string; role: string | null }) {
    const t = useT();
    const roleLabel = role ? t(`role.${role}`) : '';
    return (
        <div className="flex items-center gap-2.5 rounded-md bg-panel-2 p-3">
            <div aria-hidden="true" className="flex size-9 items-center justify-center rounded-full bg-brand text-sm font-bold text-on-brand">
                {name.slice(0, 1).toUpperCase()}
            </div>
            <div className="flex min-w-0 flex-col">
                <span className="truncate text-sm font-bold">{name}</span>
                <span className="text-xs text-muted">{roleLabel}</span>
            </div>
        </div>
    );
}

export function LogoutButton({ className }: { className?: string }) {
    const t = useT();
    return (
        <button
            type="button"
            onClick={() => router.post('/logout')}
            className={clsx('flex min-h-11 items-center gap-3 rounded-sm px-3.5 font-semibold text-ink hover:bg-panel-2', className)}
        >
            <LogOut className="size-5" aria-hidden />
            {t('Sign out')}
        </button>
    );
}

export function SettingsTabs({ tabs }: { tabs: { label: string; href: string }[] }) {
    const path = usePage().url.split('?')[0];
    return (
        <nav aria-label="Settings" className="-mx-1 flex gap-1 overflow-x-auto border-b border-line">
            {tabs.map((tab) => (
                <Link
                    key={tab.href}
                    href={tab.href}
                    aria-current={path === tab.href ? 'page' : undefined}
                    className="flex min-h-11 items-center border-b-[3px] border-transparent px-4 font-semibold whitespace-nowrap text-muted aria-[current=page]:border-brand aria-[current=page]:font-bold aria-[current=page]:text-brand"
                >
                    {tab.label}
                </Link>
            ))}
        </nav>
    );
}

export { Settings as SettingsIcon };
