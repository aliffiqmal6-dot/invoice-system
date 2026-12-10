import { router, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Card, Field, Input, PageHeader, Select } from '@/components/ui';
import AppLayout, { LogoutButton, SettingsTabs } from '@/layouts/app-layout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

export function useAccountTabs() {
    const t = useT();
    return [
        { label: t('Profile'), href: '/settings/profile' },
        { label: t('Security'), href: '/settings/security' },
    ];
}

export default function Profile() {
    const t = useT();
    const { auth, locale, locales } = usePage<SharedProps>().props;
    const tabs = useAccountTabs();

    const profile = useForm({ name: auth.user?.name ?? '', email: auth.user?.email ?? '' });
    const password = useForm({ current_password: '', password: '', password_confirmation: '' });

    const saveProfile = (e: FormEvent) => {
        e.preventDefault();
        profile.put('/user/profile-information', { errorBag: 'updateProfileInformation', preserveScroll: true });
    };

    const savePassword = (e: FormEvent) => {
        e.preventDefault();
        password.put('/user/password', {
            errorBag: 'updatePassword',
            preserveScroll: true,
            onSuccess: () => password.reset(),
            onError: () => password.reset('current_password', 'password', 'password_confirmation'),
        });
    };

    return (
        <AppLayout title={t('My account')}>
            <PageHeader title={t('My account')} />
            <SettingsTabs tabs={tabs} />

            <div className="flex max-w-[860px] flex-col gap-4">
                <Card title={t('Language')} description={t('Language of the screens you see.')}>
                    <Field label={t('Language')}>
                        {(id) => (
                            <Select id={id} value={locale} onChange={(e) => router.put('/settings/locale', { locale: e.target.value }, { preserveScroll: true })} className="sm:max-w-xs">
                                {Object.entries(locales).map(([code, name]) => (
                                    <option key={code} value={code}>
                                        {name}
                                    </option>
                                ))}
                            </Select>
                        )}
                    </Field>
                </Card>

                <Card title={t('Profile')}>
                    <form onSubmit={saveProfile} className="flex flex-col gap-4" noValidate>
                        <Field label={t('Name')} error={profile.errors.name}>
                            {(id, d) => <Input id={id} autoComplete="name" value={profile.data.name} onChange={(e) => profile.setData('name', e.target.value)} aria-describedby={d} />}
                        </Field>
                        <Field label={t('Email')} error={profile.errors.email}>
                            {(id, d) => (
                                <Input id={id} type="email" autoComplete="email" value={profile.data.email} onChange={(e) => profile.setData('email', e.target.value)} aria-describedby={d} />
                            )}
                        </Field>
                        <Button type="submit" variant="primary" className="self-start" disabled={profile.processing || !profile.isDirty}>
                            {t('Save')}
                        </Button>
                    </form>
                </Card>

                <Card title={t('Change password')}>
                    <form onSubmit={savePassword} className="flex flex-col gap-4" noValidate>
                        <Field label={t('Current password')} error={password.errors.current_password}>
                            {(id, d) => (
                                <Input id={id} type="password" autoComplete="current-password" value={password.data.current_password} onChange={(e) => password.setData('current_password', e.target.value)} aria-describedby={d} />
                            )}
                        </Field>
                        <Field label={t('New password')} error={password.errors.password} hint={t('At least 10 characters, with letters and numbers.')}>
                            {(id, d) => (
                                <Input id={id} type="password" autoComplete="new-password" value={password.data.password} onChange={(e) => password.setData('password', e.target.value)} aria-describedby={d} />
                            )}
                        </Field>
                        <Field label={t('Confirm new password')}>
                            {(id) => (
                                <Input id={id} type="password" autoComplete="new-password" value={password.data.password_confirmation} onChange={(e) => password.setData('password_confirmation', e.target.value)} />
                            )}
                        </Field>
                        <Button type="submit" variant="primary" className="self-start" disabled={password.processing}>
                            {t('Change password')}
                        </Button>
                    </form>
                </Card>

                <LogoutButton className="self-start border border-line-strong bg-panel lg:hidden" />
            </div>
        </AppLayout>
    );
}
