import { router, useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Badge, Button, Card, Field, Input, PageHeader, Select } from '@/components/ui';
import AppLayout, { SettingsTabs } from '@/layouts/app-layout';
import { useT } from '@/lib/i18n';
import { useBusinessTabs } from './company';

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: string | null;
    isActive: boolean;
    twoFactorEnabled: boolean;
    lastLoginAt: string | null;
    isSelf: boolean;
}

export default function Users({ users, roles }: { users: UserRow[]; roles: string[] }) {
    const t = useT();
    const tabs = useBusinessTabs();
    const form = useForm({ name: '', email: '', role: 'staff' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/settings/users', { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <AppLayout title={t('Users')}>
            <PageHeader eyebrow={t('Business')} title={t('Users')} />
            <SettingsTabs tabs={tabs} />

            <div className="flex flex-col gap-4 lg:flex-row lg:items-start">
                <section aria-labelledby="user-list" className="flex min-w-0 grow flex-col gap-3">
                    <h2 id="user-list" className="text-xl font-extrabold">
                        {t(':count users', { count: users.length })}
                    </h2>
                    <ul className="flex flex-col gap-2">
                        {users.map((user) => (
                            <UserItem key={user.id} user={user} roles={roles} />
                        ))}
                    </ul>
                </section>

                <Card title={t('Add user')} description={t('They get an email with a link to set their own password.')} className="lg:w-[360px] lg:shrink-0">
                    <form onSubmit={submit} className="flex flex-col gap-4" noValidate>
                        <Field label={t('Name')} error={form.errors.name}>
                            {(id, d) => <Input id={id} value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} aria-describedby={d} aria-invalid={Boolean(form.errors.name)} />}
                        </Field>
                        <Field label={t('Email')} error={form.errors.email}>
                            {(id, d) => (
                                <Input id={id} type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} aria-describedby={d} aria-invalid={Boolean(form.errors.email)} />
                            )}
                        </Field>
                        <Field label={t('Role')} error={form.errors.role} hint={t(`role.${form.data.role}.description`)}>
                            {(id, d) => (
                                <Select id={id} value={form.data.role} onChange={(e) => form.setData('role', e.target.value)} aria-describedby={d}>
                                    {roles.map((role) => (
                                        <option key={role} value={role}>
                                            {t(`role.${role}`)}
                                        </option>
                                    ))}
                                </Select>
                            )}
                        </Field>
                        <Button type="submit" variant="primary" disabled={form.processing}>
                            {t('Add user')}
                        </Button>
                    </form>
                </Card>
            </div>
        </AppLayout>
    );
}

function UserItem({ user, roles }: { user: UserRow; roles: string[] }) {
    const t = useT();
    const [role, setRole] = useState(user.role ?? 'staff');
    const [saving, setSaving] = useState(false);

    const save = (next: { role?: string; is_active?: boolean }) => {
        setSaving(true);
        router.put(
            `/settings/users/${user.id}`,
            { role: next.role ?? role, is_active: next.is_active ?? user.isActive },
            { preserveScroll: true, onFinish: () => setSaving(false) },
        );
    };

    return (
        <li className="flex flex-wrap items-center gap-3 rounded-md border border-line bg-panel p-4">
            <div className="flex min-w-0 grow flex-col">
                <span className="font-bold">
                    {user.name} {user.isSelf && <span className="text-sm font-semibold text-muted">({t('you')})</span>}
                </span>
                <span className="truncate text-[13px] text-muted">{user.email}</span>
            </div>
            <div className="flex flex-wrap gap-2">
                <Badge tone={user.isActive ? 'ok' : 'neutral'}>{user.isActive ? t('Active') : t('Deactivated')}</Badge>
                <Badge tone={user.twoFactorEnabled ? 'ok' : 'warn'}>{user.twoFactorEnabled ? t('2FA on') : t('2FA off')}</Badge>
            </div>
            {user.isSelf ? (
                <span className="text-sm font-semibold">{t(`role.${user.role}`)}</span>
            ) : (
                <div className="flex flex-wrap items-center gap-2">
                    <label className="sr-only" htmlFor={`role-${user.id}`}>
                        {t('Role for :name', { name: user.name })}
                    </label>
                    <Select
                        id={`role-${user.id}`}
                        value={role}
                        disabled={saving}
                        onChange={(e) => {
                            setRole(e.target.value);
                            save({ role: e.target.value });
                        }}
                        className="min-h-11 w-auto"
                    >
                        {roles.map((r) => (
                            <option key={r} value={r}>
                                {t(`role.${r}`)}
                            </option>
                        ))}
                    </Select>
                    <Button variant={user.isActive ? 'danger' : 'secondary'} className="min-h-11" disabled={saving} onClick={() => save({ is_active: !user.isActive })}>
                        {user.isActive ? t('Deactivate') : t('Reactivate')}
                    </Button>
                </div>
            )}
        </li>
    );
}
