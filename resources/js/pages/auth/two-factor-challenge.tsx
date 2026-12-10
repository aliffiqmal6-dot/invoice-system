import { useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Button, Field, Input } from '@/components/ui';
import AuthLayout from '@/layouts/auth-layout';
import { useT } from '@/lib/i18n';

export default function TwoFactorChallenge() {
    const t = useT();
    const [useRecovery, setUseRecovery] = useState(false);
    const form = useForm({ code: '', recovery_code: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((data) => (useRecovery ? { recovery_code: data.recovery_code } : { code: data.code }));
        form.post('/two-factor-challenge');
    };

    return (
        <AuthLayout
            title={t('Two-factor check')}
            description={useRecovery ? t('Enter one of your recovery codes.') : t('Enter the 6-digit code from your authenticator app.')}
        >
            <form onSubmit={submit} className="flex flex-col gap-4" noValidate>
                {useRecovery ? (
                    <Field label={t('Recovery code')} error={form.errors.recovery_code}>
                        {(id, describedBy) => (
                            <Input
                                id={id}
                                autoComplete="one-time-code"
                                autoFocus
                                value={form.data.recovery_code}
                                onChange={(e) => form.setData('recovery_code', e.target.value)}
                                aria-invalid={Boolean(form.errors.recovery_code)}
                                aria-describedby={describedBy}
                            />
                        )}
                    </Field>
                ) : (
                    <Field label={t('Code')} error={form.errors.code}>
                        {(id, describedBy) => (
                            <Input
                                id={id}
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                maxLength={6}
                                autoFocus
                                value={form.data.code}
                                onChange={(e) => form.setData('code', e.target.value.replace(/\D/g, ''))}
                                aria-invalid={Boolean(form.errors.code)}
                                aria-describedby={describedBy}
                                className="text-center text-2xl tracking-[0.4em]"
                            />
                        )}
                    </Field>
                )}
                <Button type="submit" variant="primary" disabled={form.processing}>
                    {t('Continue')}
                </Button>
                <button type="button" onClick={() => setUseRecovery(!useRecovery)} className="min-h-11 self-start text-sm font-bold text-brand">
                    {useRecovery ? t('Use authenticator code') : t('Use a recovery code')}
                </button>
            </form>
        </AuthLayout>
    );
}
