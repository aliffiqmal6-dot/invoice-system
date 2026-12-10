export type RoleName = 'admin' | 'accounts' | 'staff';

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    role: RoleName | null;
    twoFactorEnabled: boolean;
    permissions: string[];
}

export interface SharedProps {
    [key: string]: unknown;
    appName: string;
    locale: 'ms' | 'en';
    locales: Record<string, string>;
    translations: Record<string, string>;
    auth: {
        user: AuthUser | null;
        company: { name: string } | null;
    };
    can: { manageSettings?: boolean; manageUsers?: boolean };
    flash: { success?: string | null; error?: string | null; status?: string | null };
    errors: Record<string, string>;
}
