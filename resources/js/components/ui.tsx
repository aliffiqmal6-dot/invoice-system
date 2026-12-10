import clsx from 'clsx';
import type { ButtonHTMLAttributes, InputHTMLAttributes, ReactNode, SelectHTMLAttributes, TextareaHTMLAttributes } from 'react';
import { useId } from 'react';

type ButtonVariant = 'primary' | 'secondary' | 'danger' | 'ghost';

const buttonClasses: Record<ButtonVariant, string> = {
    primary: 'bg-brand text-on-brand hover:bg-brand-strong',
    secondary: 'border border-line-strong bg-panel text-ink hover:bg-panel-2',
    danger: 'border border-bad bg-panel text-bad hover:bg-soft',
    ghost: 'text-brand hover:bg-soft',
};

export function Button({
    variant = 'secondary',
    className,
    type = 'button',
    ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: ButtonVariant }) {
    return (
        <button
            type={type}
            className={clsx(
                'inline-flex min-h-12 items-center justify-center gap-2 rounded-md px-5 text-[15px] font-bold transition-colors disabled:cursor-not-allowed disabled:opacity-55',
                buttonClasses[variant],
                className,
            )}
            {...props}
        />
    );
}

interface FieldProps {
    label: string;
    error?: string;
    hint?: string;
    children: (id: string, describedBy: string | undefined) => ReactNode;
}

/** Label, control, hint and error, wired together for screen readers. */
export function Field({ label, error, hint, children }: FieldProps) {
    const id = useId();
    const hintId = hint ? `${id}-hint` : undefined;
    const errorId = error ? `${id}-error` : undefined;
    const describedBy = [hintId, errorId].filter(Boolean).join(' ') || undefined;

    return (
        <div className="flex flex-col gap-1.5">
            <label htmlFor={id} className="text-sm font-bold">
                {label}
            </label>
            {children(id, describedBy)}
            {hint && (
                <p id={hintId} className="text-[13px] leading-[18px] text-muted">
                    {hint}
                </p>
            )}
            {error && (
                <p id={errorId} role="alert" className="text-[13px] leading-[18px] font-semibold text-bad">
                    {error}
                </p>
            )}
        </div>
    );
}

const controlClasses =
    'w-full rounded-sm border border-control bg-panel px-3.5 text-[15px] text-ink placeholder:text-muted aria-[invalid=true]:border-bad';

export function Input({ className, ...props }: InputHTMLAttributes<HTMLInputElement>) {
    return <input className={clsx(controlClasses, 'min-h-12', className)} {...props} />;
}

export function Select({ className, ...props }: SelectHTMLAttributes<HTMLSelectElement>) {
    return <select className={clsx(controlClasses, 'min-h-12', className)} {...props} />;
}

export function Textarea({ className, ...props }: TextareaHTMLAttributes<HTMLTextAreaElement>) {
    return <textarea className={clsx(controlClasses, 'min-h-28 py-3', className)} {...props} />;
}

export function Card({ title, description, children, className }: { title?: string; description?: string; children: ReactNode; className?: string }) {
    return (
        <section className={clsx('flex flex-col gap-4 rounded-md border border-line bg-panel p-5', className)}>
            {(title || description) && (
                <div className="flex flex-col gap-1">
                    {title && <h2 className="text-xl leading-[26px] font-extrabold">{title}</h2>}
                    {description && <p className="text-[13px] leading-[18px] text-muted">{description}</p>}
                </div>
            )}
            {children}
        </section>
    );
}

type Tone = 'ok' | 'warn' | 'bad' | 'neutral' | 'brand';

const toneText: Record<Tone, string> = {
    ok: 'text-ok',
    warn: 'text-warn',
    bad: 'text-bad',
    neutral: 'text-muted',
    brand: 'text-brand',
};

const toneDot: Record<Tone, string> = {
    ok: 'bg-ok',
    warn: 'bg-warn',
    bad: 'bg-bad',
    neutral: 'bg-muted',
    brand: 'bg-brand',
};

/** Status is never colour alone: a dot plus a word. */
export function Badge({ tone = 'neutral', children }: { tone?: Tone; children: ReactNode }) {
    return (
        <span className={clsx('inline-flex h-7 items-center gap-1.5 rounded-full bg-panel-2 px-3 text-[13px] font-bold whitespace-nowrap', toneText[tone])}>
            <span aria-hidden="true" className={clsx('size-2 rounded-full', toneDot[tone])} />
            {children}
        </span>
    );
}

export function PageHeader({ eyebrow, title, actions }: { eyebrow?: string; title: string; actions?: ReactNode }) {
    return (
        <div className="flex flex-wrap items-center gap-3">
            <div className="flex grow flex-col gap-0.5">
                {eyebrow && <span className="text-[11px] leading-[14px] font-bold tracking-[1.6px] text-muted uppercase">{eyebrow}</span>}
                <h1 className="text-[28px] leading-[34px] font-extrabold">{title}</h1>
            </div>
            {actions}
        </div>
    );
}

export function EmptyState({ title, children }: { title: string; children?: ReactNode }) {
    return (
        <div className="flex flex-col items-start gap-2 rounded-md border border-dashed border-control bg-panel p-6">
            <p className="font-bold">{title}</p>
            {children && <div className="text-sm text-muted">{children}</div>}
        </div>
    );
}
