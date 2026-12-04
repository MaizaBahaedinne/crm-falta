export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    isSuperAdmin: boolean;
    hasTenant: boolean;
    canManageTeam: boolean;
    tenants: { id: number; name: string }[];
    currentTenantId: number | null;
    /** Modules optionnels inclus dans le plan (finance, marketing, automation, ai). */
    features: string[];
    canManageBilling: boolean;
    unreadNotifications: number;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
