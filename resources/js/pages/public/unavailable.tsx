import { Head } from '@inertiajs/react';
import { useT } from '@/lib/i18n';

export default function Unavailable() {
    const t = useT();
    return (
        <>
            <Head title={t('Link not available')} />
            <main className="flex min-h-dvh items-center justify-center bg-bg px-4">
                <div className="flex max-w-md flex-col gap-3 rounded-md border border-line bg-panel p-6 text-center">
                    <h1 className="text-2xl font-extrabold">{t('Link not available')}</h1>
                    <p className="text-sm text-muted">{t('This link has expired or was cancelled. Please ask the sender for a new link.')}</p>
                </div>
            </main>
        </>
    );
}
