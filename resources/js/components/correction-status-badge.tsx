import { Badge } from '@/components/ui/badge';
import type { CorrectionStatus } from '@/types/correction';

const labels: Record<CorrectionStatus, string> = {
    pending: '申請中',
    approved: '承認済み',
    rejected: '却下',
};

export default function CorrectionStatusBadge({
    status,
}: {
    status: CorrectionStatus;
}) {
    return (
        <Badge variant={status === 'pending' ? 'default' : 'outline'}>
            {labels[status]}
        </Badge>
    );
}
