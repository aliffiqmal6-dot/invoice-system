import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Field, Input } from '@/components/ui';
import AuthLayout from '@/layouts/auth-layout';
import { useT } from '@/lib/i18n';

export default function ResetPassword({ email, token }: { email: string; token: string }) {
    const t = useT();
    const form = useForm({ token, email, password: '', password_confirmation: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') });
    };

    return (
        <AuthLayout title={t('Set a new password')}>
            <form onSubmit={submit} className="flex flex-col gap-4" noValidate>
                <Field label={t('Email')} error={form.errors.email}>
                    {(id, describedBy) => (
                        <Input id={id} type="email" autoComplete="username" readOnly value={form.data.email} aria-describedby={describedBy} />
                    )}
                </Field>
                <Field label={t('New password')} error={form.errors.password} hint={t('At least 10 characters, with letters and numbers.')}>
                    {(id, describedBy) => (
                        <Input
                            id={id}
                            type="password"
                            autoComplete="new-password"
                            required
                            autoFocus
                            value={form.data.password}
                            onChange={(e) => form.setData('password', e.target.value)}
                            aria-invalid={Boolean(form.errors.password)}
                            aria-describedby={describedBy}
                        />
                    )}
                </Field>
                <Field label={t('Confirm new password')}>
                    {(id) => (
                        <Input
                            id={id}
                            type="password"
                            autoComplete="new-password"
                            required
                            value={form.data.password_confirmation}
                            onChange={(e) => form.setData('password_confirmation', e.target.value)}
                        />
                    )}
                </Field>
                <Button type="submit" variant="primary" disabled={form.processing}>
                    {t('Save password')}
                </Button>
            </form>
        </AuthLayout>
    );
}
