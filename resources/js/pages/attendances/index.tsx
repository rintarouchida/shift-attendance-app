import { Head, Link } from '@inertiajs/react';
import PeriodNavigation from '@/components/period-navigation';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDay, formatMinutes } from '@/lib/dates';
import { index } from '@/routes/attendances';
import { create } from '@/routes/corrections';
import type { BreadcrumbItem } from '@/types';

type AttendanceRow = {
    id: number;
    work_date: string;
    clock_in: string;
    clock_out: string | null;
    is_next_day: boolean;
    /** 退勤の記録がなければ null（時間はすべて分） */
    break: number | null;
    worked: number | null;
    night: number | null;
};

type Props = {
    month: { label: string; previous: string; next: string };
    attendances: AttendanceRow[];
    total: { worked: number; night: number };
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: '自分の出退勤', href: index() },
];

export default function AttendancesIndex({ month, attendances, total }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`自分の出退勤 ${month.label}`} />

            <div className="max-w-2xl space-y-6 p-4">
                <PeriodNavigation
                    label={month.label}
                    unit="月"
                    previous={index(month.previous)}
                    next={index(month.next)}
                />

                <dl className="grid grid-cols-2 gap-3">
                    <div className="rounded-lg border p-4">
                        <dt className="text-sm text-muted-foreground">
                            勤務時間の合計
                        </dt>
                        <dd className="mt-1 text-lg font-semibold tabular-nums">
                            {formatMinutes(total.worked)}
                        </dd>
                    </div>
                    <div className="rounded-lg border p-4">
                        <dt className="text-sm text-muted-foreground">
                            うち深夜（夜10時〜朝5時）
                        </dt>
                        <dd className="mt-1 text-lg font-semibold tabular-nums">
                            {formatMinutes(total.night)}
                        </dd>
                    </div>
                </dl>

                {attendances.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        この月の出退勤の記録はありません。
                    </p>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {attendances.map((row) => (
                            <li key={row.id} className="space-y-1 p-4">
                                <div className="flex items-center justify-between gap-3">
                                    <span className="font-medium">
                                        {formatDay(row.work_date)}
                                    </span>
                                    <span className="tabular-nums">
                                        {row.clock_in}〜
                                        {row.is_next_day && '翌'}
                                        {row.clock_out}
                                    </span>
                                </div>
                                {row.worked === null ? (
                                    <Badge variant="outline">退勤なし</Badge>
                                ) : (
                                    <p className="text-sm text-muted-foreground tabular-nums">
                                        勤務 {formatMinutes(row.worked)} / 休憩{' '}
                                        {formatMinutes(row.break ?? 0)}
                                        {row.night
                                            ? ` / 深夜 ${formatMinutes(row.night)}`
                                            : ''}
                                    </p>
                                )}
                                <Link
                                    href={create({
                                        query: { attendance: row.id },
                                    })}
                                    className="inline-block py-1 text-sm underline underline-offset-4"
                                >
                                    修正を申請
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
                <Button variant="outline" asChild>
                    <Link href={create()}>記録がない日の申請</Link>
                </Button>
                <p className="text-xs text-muted-foreground">
                    休憩は、出勤から退勤までが6時間を超えると45分、8時間を超えると60分を勤務時間から自動で引きます。
                </p>
            </div>
        </AppLayout>
    );
}
