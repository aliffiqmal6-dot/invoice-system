import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { OfflineBanner } from '@/components/online-status';
import { useT } from '@/lib/i18n';

export default function AuthLayout({ title, description, children }: { title: string; description?: string; children: ReactNode }) {
    const t = useT();
    return (
        <>
            <Head title={title} />
            <OfflineBanner />
            <div className="flex min-h-dvh flex-col lg:flex-row">
                <div className="flex flex-col justify-center gap-3 bg-brand px-6 py-8 text-on-brand lg:w-1/2 lg:px-16">
                    <div className="font-head text-2xl font-extrabold tracking-[0.5px] lg:text-4xl">KOTAKFLASH</div>
                    <p className="max-w-sm text-sm opacity-90 lg:text-base">{t('Invoices and accounts')}</p>
                </div>
                <main className="flex grow items-center justify-center px-4 py-10 sm:px-6">
                    <div className="flex w-full max-w-sm flex-col gap-6">
                        <div className="flex flex-col gap-1">
                            <h1 className="text-[28px] leading-[34px] font-extrabold">{title}</h1>
                            {description && <p className="text-sm text-muted">{description}</p>}
                        </div>
                        {children}
                    </div>
                </main>
            </div>
        </>
    );
}
