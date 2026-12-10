import { router, useForm } from '@inertiajs/react';
import { useEffect, useState, type FormEvent } from 'react';
import { Badge, Button, Card, Field, Input, PageHeader } from '@/components/ui';
import AppLayout, { SettingsTabs } from '@/layouts/app-layout';
import { useT } from '@/lib/i18n';
import { useAccountTabs } from './profile';

interface Props {
    twoFactor: { enabled: boolean; pendingConfirmation: boolean; required: boolean };
}

async function getJson<T>(url: string): Promise<T> {
    const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
    if (!response.ok) throw new Error(String(response.status));
    return response.json() as Promise<T>;
}

export default function Security({ twoFactor }: Props) {
    const t = useT();
    const tabs = useAccountTabs();
    const [qrSvg, setQrSvg] = useState<string | null>(null);
    const [recoveryCodes, setRecoveryCodes] = useState<string[] | null>(null);
    const [busy, setBusy] = useState(false);
    const [needPassword, setNeedPassword] = useState(false);
    const confirm = useForm({ code: '' });
    const passwordForm = useForm({ password: '' });

    useEffect(() => {
        if (twoFactor.pendingConfirmation) {
            getJson<{ svg: string }>('/user/two-factor-qr-code').then((data) => setQrSvg(data.svg)).catch(() => setQrSvg(null));
        }
    }, [twoFactor.pendingConfirmation]);

    const postEnable = () => {
        setBusy(true);
        router.post('/user/two-factor-authentication', {}, { preserveScroll: true, onFinish: () => setBusy(false) });
    };

    // Turning on 2FA is a protected action: ask for the password here instead of leaving the page.
    const enable = async () => {
        const status = await getJson<{ confirmed: boolean }>('/user/confirmed-password-status').catch(() => ({ confirmed: false }));
        if (status.confirmed) {
            postEnable();
        } else {
            setNeedPassword(true);
        }
    };

    const submitPassword = (e: FormEvent) => {
        e.preventDefault();
        passwordForm.post('/user/confirm-password', {
            preserveScroll: true,
            onSuccess: () => {
                passwordForm.reset();
                setNeedPassword(false);
                postEnable();
            },
            onError: () => passwordForm.reset(),
        });
    };

    const disable = () => {
        setBusy(true);
        router.delete('/user/two-factor-authentication', { preserveScroll: true, onFinish: () => setBusy(false) });
    };

    const submitConfirm = (e: FormEvent) => {
        e.preventDefault();
        confirm.post('/user/confirmed-two-factor-authentication', {
            errorBag: 'confirmTwoFactorAuthentication',
            preserveScroll: true,
            onSuccess: () => {
                confirm.reset();
                getJson<string[]>('/user/two-factor-recovery-codes').then(setRecoveryCodes).catch(() => setRecoveryCodes(null));
            },
        });
    };

    return (
        <AppLayout title={t('Security')}>
            <PageHeader title={t('My account')} />
            <SettingsTabs tabs={tabs} />

            <div className="flex max-w-[860px] flex-col gap-4">
                {twoFactor.required && !twoFactor.enabled && (
                    <p role="alert" className="rounded-md border border-warn bg-panel p-4 text-sm font-semibold text-warn">
                        {t('Your role handles money and settings. Turn on two-factor authentication to continue using the app.')}
                    </p>
                )}

                <Card title={t('Two-factor authentication')} description={t('Each sign-in also asks for a code from an authenticator app on your phone.')}>
                    <div>
                        <Badge tone={twoFactor.enabled ? 'ok' : 'warn'}>{twoFactor.enabled ? t('On') : t('Off')}</Badge>
                    </div>

                    {!twoFactor.enabled && !twoFactor.pendingConfirmation && !needPassword && (
                        <Button variant="primary" className="self-start" onClick={enable} disabled={busy}>
                            {t('Turn on')}
                        </Button>
                    )}

                    {needPassword && (
                        <form onSubmit={submitPassword} className="flex flex-col gap-3 sm:max-w-xs" noValidate>
                            <Field label={t('Password')} error={passwordForm.errors.password} hint={t('This is a protected action. Enter your password to continue.')}>
                                {(id, d) => (
                                    <Input
                                        id={id}
                                        type="password"
                                        autoComplete="current-password"
                                        autoFocus
                                        value={passwordForm.data.password}
                                        onChange={(e) => passwordForm.setData('password', e.target.value)}
                                        aria-describedby={d}
                                        aria-invalid={Boolean(passwordForm.errors.password)}
                                    />
                                )}
                            </Field>
                            <Button type="submit" variant="primary" disabled={passwordForm.processing || passwordForm.data.password === ''}>
                                {t('Continue')}
                            </Button>
                        </form>
                    )}

                    {twoFactor.pendingConfirmation && (
                        <div className="flex flex-col gap-4">
                            <ol className="list-decimal space-y-1 pl-5 text-sm">
                                <li>{t('Open an authenticator app (for example Google Authenticator or Microsoft Authenticator).')}</li>
                                <li>{t('Scan this QR code.')}</li>
                                <li>{t('Enter the 6-digit code the app shows.')}</li>
                            </ol>
                            {qrSvg ? (
                                <div
                                    className="self-start rounded-md bg-white p-3"
                                    role="img"
                                    aria-label={t('QR code for your authenticator app')}
                                    dangerouslySetInnerHTML={{ __html: qrSvg }}
                                />
                            ) : (
                                <p className="text-sm text-muted">{t('Loading QR code…')}</p>
                            )}
                            <form onSubmit={submitConfirm} className="flex flex-col gap-3 sm:max-w-xs" noValidate>
                                <Field label={t('Code')} error={confirm.errors.code}>
                                    {(id, d) => (
                                        <Input
                                            id={id}
                                            inputMode="numeric"
                                            autoComplete="one-time-code"
                                            maxLength={6}
                                            value={confirm.data.code}
                                            onChange={(e) => confirm.setData('code', e.target.value.replace(/\D/g, ''))}
                                            aria-describedby={d}
                                            aria-invalid={Boolean(confirm.errors.code)}
                                        />
                                    )}
                                </Field>
                                <Button type="submit" variant="primary" disabled={confirm.processing || confirm.data.code.length !== 6}>
                                    {t('Confirm and turn on')}
                                </Button>
                            </form>
                        </div>
                    )}

                    {recoveryCodes && (
                        <div className="flex flex-col gap-2 rounded-md bg-bg p-4">
                            <p className="font-bold">{t('Save these recovery codes')}</p>
                            <p className="text-sm text-muted">{t('Each code works once if you lose your phone. Keep them somewhere safe.')}</p>
                            <ul className="grid grid-cols-2 gap-1 font-mono text-sm">
                                {recoveryCodes.map((code) => (
                                    <li key={code}>{code}</li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {twoFactor.enabled && !twoFactor.required && (
                        <Button variant="danger" className="self-start" onClick={disable} disabled={busy}>
                            {t('Turn off')}
                        </Button>
                    )}
                </Card>
            </div>
        </AppLayout>
    );
}
