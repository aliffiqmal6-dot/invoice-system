import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Field, Input } from '@/components/ui';
import AuthLayout from '@/layouts/auth-layout';
import { useT } from '@/lib/i18n';

export default function ConfirmPassword() {
    const t = useT();
    const form = useForm({ password: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/user/confirm-password', { onFinish: () => form.reset('password') });
    };

    return (
        <AuthLayout title={t('Confirm your password')} description={t('This is a protected action. Enter your password to continue.')}>
            <form onSubmit={submit} className="flex flex-col gap-4" noValidate>
                <Field label={t('Password')} error={form.errors.password}>
                    {(id, describedBy) => (
                        <Input
                            id={id}
                            type="password"
                            autoComplete="current-password"
                            autoFocus
                            value={form.data.password}
                            onChange={(e) => form.setData('password', e.target.value)}
                            aria-invalid={Boolean(form.errors.password)}
                            aria-describedby={describedBy}
                        />
                    )}
                </Field>
                <Button type="submit" variant="primary" disabled={form.processing}>
                    {t('Confirm')}
                </Button>
            </form>
        </AuthLayout>
    );
}
