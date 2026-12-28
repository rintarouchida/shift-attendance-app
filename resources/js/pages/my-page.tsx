import { Head, Link } from '@inertiajs/react';
import CorrectionList from '@/components/correction-list';
import Heading from '@/components/heading';
import AppLayout from '@/layouts/app-layout';
import { formatDay, formatTimeRange } from '@/lib/dates';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as correctionsIndex } from '@/routes/corrections';
import { index as shiftsIndex } from '@/routes/shifts';
import type { BreadcrumbItem } from '@/types';
import type { CorrectionSummary } from '@/types/correction';

type Props = {
    week: { label: string; is_published: boolean };
    shifts: {
        id: number;
        date: string;
        start: string;
        end: string;
        is_today: boolean;
    }[];
    corrections: CorrectionSummary[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'マイページ', href: dashboard() },
];

export default function MyPage({ week, shifts, corrections }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="マイページ" />

            <div className="max-w-2xl space-y-10 p-4">
                <section>
                    <Heading title="今週のシフト" description={week.label} />
                    {shifts.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            {week.is_published
                                ? '今週のシフトはありません。'
                                : '今週のシフトは、まだ公開されていません。'}
                        </p>
                    ) : (
                        <ul className="divide-y rounded-lg border">
                            {shifts.map((shift) => (
                                <li
                                    key={shift.id}
                                    className={cn(
                                        'flex justify-between gap-3 p-4',
                                        shift.is_today &&
                                            'bg-muted font-medium',
                                    )}
                                >
                                    <span>
                                        {formatDay(shift.date)}
                                        {shift.is_today && (
                                            <span className="ml-2 text-xs">
                                                今日
                                            </span>
                                        )}
                                    </span>
                                    <span className="tabular-nums">
                                        {formatTimeRange(
                                            shift.start,
                                            shift.end,
                                        )}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                    <Link
                        href={shiftsIndex()}
                        className="mt-3 inline-block py-1 text-sm underline underline-offset-4"
                    >
                        全員のシフトを見る
                    </Link>
                </section>

                <section>
                    <Heading title="出退勤の修正申請の状況" />
                    <CorrectionList corrections={corrections} />
                    <Link
                        href={correctionsIndex()}
                        className="mt-3 inline-block py-1 text-sm underline underline-offset-4"
                    >
                        申請の一覧を見る
                    </Link>
                </section>
            </div>
        </AppLayout>
    );
}
