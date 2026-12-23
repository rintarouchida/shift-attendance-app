import type { Role } from './auth';

export type AvailabilityWeek = {
    id: number;
    label: string;
    deadline: string | null;
    is_open: boolean;
    submitted_at: string | null;
};

export type AvailabilitySlot = {
    date: string;
    start: string;
    end: string;
};

export type BoardShift = AvailabilitySlot & {
    id: number | null;
    user_id: number;
};

export type StaffingHour = { required: number; placed: number };

export type BoardAnalysis = {
    staffing: {
        days: { date: string; hours: StaffingHour[] }[];
        shortage_hours: number;
    };
    /** 希望の外に入れたシフトの、shifts 内での位置 */
    outside: number[];
};

export type BoardStaff = {
    id: number;
    name: string;
    role: Role;
    is_active: boolean;
    /** 希望を提出しないロールは null */
    has_submitted: boolean | null;
    availabilities: AvailabilitySlot[];
};
