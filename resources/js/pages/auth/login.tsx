import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Field, Input } from '@/components/ui';
import AuthLayout from '@/layouts/auth-layout';
import { useT } from '@/lib/i18n';

export default function Login({ status }: { status?: string }) {
    const t = useT();
    const form = useForm({ email: '', password: '', remember: false });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/login', { onFinish: () => form.reset('password') });
    };

    return (
        <AuthLayout title={t('Sign in')}>
            {status && (
                <p role="status" className="rounded-sm bg-panel-2 p-3 text-sm font-semibold text-ok">
                    {t(status)}
                </p>
            )}
            <form onSubmit={submit} className="flex flex-col gap-4" noValidate>
                <Field label={t('Email')} error={form.errors.email}>
                    {(id, describedBy) => (
                        <Input
                            id={id}
                            type="email"
                            autoComplete="username"
                            required
                            autoFocus
                            value={form.data.email}
                            onChange={(e) => form.setData('email', e.target.value)}
                            aria-invalid={Boolean(form.errors.email)}
                            aria-describedby={describedBy}
                        />
                    )}
                </Field>
                <Field label={t('Password')} error={form.errors.password}>
                    {(id, describedBy) => (
                        <Input
                            id={id}
                            type="password"
                            autoComplete="current-password"
                            required
                            value={form.data.password}
                            onChange={(e) => form.setData('password', e.target.value)}
                            aria-invalid={Boolean(form.errors.password)}
                            aria-describedby={describedBy}
                        />
                    )}
                </Field>
                <label className="flex min-h-11 items-center gap-3 text-sm">
                    <input
                        type="checkbox"
                        className="size-5 accent-brand"
                        checked={form.data.remember}
                        onChange={(e) => form.setData('remember', e.target.checked)}
                    />
                    {t('Remember me on this device')}
                </label>
                <Button type="submit" variant="primary" disabled={form.processing}>
                    {form.processing ? t('Signing in…') : t('Sign in')}
                </Button>
                <Link href="/forgot-password" className="min-h-11 self-start py-2 text-sm font-bold text-brand underline-offset-4 hover:underline">
                    {t('Forgot password?')}
                </Link>
            </form>
        </AuthLayout>
    );
}
