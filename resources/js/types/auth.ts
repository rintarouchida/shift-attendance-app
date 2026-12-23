export type Role = 'owner' | 'manager' | 'staff';

export type User = {
    id: number;
    name: string;
    email: string;
    role: Role;
    staff_code: string | null;
    is_active: boolean;
    avatar?: string;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    can: {
        viewStaff: boolean;
        manageDeadlines: boolean;
        manageShifts: boolean;
        manageRequirements: boolean;
        reviewCorrections: boolean;
        manageTerminals: boolean;
        viewAuditLogs: boolean;
        submitAvailability: boolean;
    };
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};

export type StaffSummary = Pick<
    User,
    'id' | 'name' | 'email' | 'role' | 'staff_code' | 'is_active'
>;
