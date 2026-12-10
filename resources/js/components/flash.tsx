import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

/** Short past-tense message after an action, read out by screen readers. */
export function Flash() {
    const t = useT();
    const { flash } = usePage<SharedProps>().props;
    const message = flash?.success ?? flash?.error ?? null;
    const isError = Boolean(flash?.error);
    const [visible, setVisible] = useState(Boolean(message));

    useEffect(() => {
        setVisible(Boolean(message));
        if (!message || isError) return;
        const timer = window.setTimeout(() => setVisible(false), 4000);
        return () => window.clearTimeout(timer);
    }, [message, isError]);

    if (!message || !visible) return null;

    return (
        <div
            role={isError ? 'alert' : 'status'}
            className={
                'fixed inset-x-4 bottom-24 z-50 mx-auto flex max-w-md items-center justify-between gap-3 rounded-md px-4 py-3 text-sm font-semibold shadow-lg lg:bottom-6 ' +
                (isError ? 'bg-bad text-white' : 'bg-ink text-white')
            }
        >
            <span>{message}</span>
            <button type="button" onClick={() => setVisible(false)} className="min-h-11 min-w-11 rounded-sm font-bold" aria-label={t('Close')}>
                ✕
            </button>
        </div>
    );
}
