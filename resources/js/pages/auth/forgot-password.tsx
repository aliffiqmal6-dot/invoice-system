import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Field, Input } from '@/components/ui';
import AuthLayout from '@/layouts/auth-layout';
import { useT } from '@/lib/i18n';

export default function ForgotPassword({ status }: { status?: string }) {
    const t = useT();
    const form = useForm({ email: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/forgot-password');
    };

    return (
        <AuthLayout title={t('Reset password')} description={t('Enter your email and we will send you a link to set a new password.')}>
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
                <Button type="submit" variant="primary" disabled={form.processing}>
                    {t('Email reset link')}
                </Button>
                <Link href="/login" className="min-h-11 self-start py-2 text-sm font-bold text-brand">
                    {t('Back to sign in')}
                </Link>
            </form>
        </AuthLayout>
    );
}
