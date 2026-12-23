export type CorrectionStatus = 'pending' | 'approved' | 'rejected';

export type CorrectionSummary = {
    id: number;
    requested: string;
    /** 申請中で、元の打刻があるときだけ入る */
    current: string | null;
    reason: string;
    status: CorrectionStatus;
    created_at: string;
    reviewed_at: string | null;
};
