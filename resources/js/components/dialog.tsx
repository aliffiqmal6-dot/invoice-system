import { useEffect, useRef, type ReactNode } from 'react';
import { useT } from '@/lib/i18n';
import { Button } from './ui';

/** Native <dialog>: focus trap, Escape to close and backdrop come from the browser. */
export function Dialog({
    open,
    onClose,
    title,
    children,
    confirmLabel,
    confirmVariant = 'primary',
    onConfirm,
    busy = false,
    confirmDisabled = false,
}: {
    open: boolean;
    onClose: () => void;
    title: string;
    children: ReactNode;
    confirmLabel: string;
    confirmVariant?: 'primary' | 'danger';
    onConfirm: () => void;
    busy?: boolean;
    confirmDisabled?: boolean;
}) {
    const t = useT();
    const ref = useRef<HTMLDialogElement>(null);

    useEffect(() => {
        const el = ref.current;
        if (!el) return;
        if (open && !el.open) el.showModal();
        if (!open && el.open) el.close();
    }, [open]);

    return (
        <dialog
            ref={ref}
            onClose={onClose}
            aria-labelledby="dialog-title"
            className="m-auto w-[min(92vw,480px)] rounded-lg border border-line bg-panel p-0 text-ink shadow-2xl backdrop:bg-ink/50"
        >
            <form
                method="dialog"
                className="flex flex-col gap-4 p-6"
                onSubmit={(e) => {
                    e.preventDefault();
                    onConfirm();
                }}
            >
                <h2 id="dialog-title" className="text-xl font-extrabold">
                    {title}
                </h2>
                <div className="flex flex-col gap-3 text-sm">{children}</div>
                <div className="flex flex-wrap justify-end gap-2">
                    <Button onClick={onClose}>{t('Cancel')}</Button>
                    <Button type="submit" variant={confirmVariant} disabled={busy || confirmDisabled}>
                        {confirmLabel}
                    </Button>
                </div>
            </form>
        </dialog>
    );
}
