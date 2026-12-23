import CorrectionStatusBadge from '@/components/correction-status-badge';
import type { CorrectionSummary } from '@/types/correction';

/** 自分の打刻修正の申請状況。 */
export default function CorrectionList({
    corrections,
}: {
    corrections: CorrectionSummary[];
}) {
    if (corrections.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">申請はありません。</p>
        );
    }

    return (
        <ul className="divide-y rounded-lg border">
            {corrections.map((correction) => (
                <li key={correction.id} className="space-y-1 p-4 text-sm">
                    <div className="flex items-start justify-between gap-3">
                        <span className="font-medium tabular-nums">
                            {correction.requested}
                        </span>
                        <CorrectionStatusBadge status={correction.status} />
                    </div>
                    {correction.current && (
                        <p className="text-muted-foreground tabular-nums">
                            今の打刻：{correction.current}
                        </p>
                    )}
                    <p className="break-words text-muted-foreground">
                        {correction.reason}
                    </p>
                </li>
            ))}
        </ul>
    );
}
