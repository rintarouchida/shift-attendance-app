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
