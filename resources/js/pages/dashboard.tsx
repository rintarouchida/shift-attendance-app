import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDay } from '@/lib/dates';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as reviewsIndex } from '@/routes/correction-reviews';
import { show as shiftBoard } from '@/routes/shift-board';
import type { BreadcrumbItem } from '@/types';

type Props = {
    today: string;
    attendances: {
        id: number;
        name: string;
        clock_in: string;
        clock_out: string | null;
    }[];
    pendingCorrections: number;
    weeks: {
        start: string;
        label: string;
        is_published: boolean;
        shortage_hours: number;
        days: { date: string; shortage_hours: number }[];
    }[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'ダッシュボード', href: dashboard() },
];

export default function Dashboard({
    today,
    attendances,
    pendingCorrections,
    weeks,
}: Props) {
    const working = attendances.filter((row) => row.clock_out === null).length;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="ダッシュボード" />

            <div className="grid items-start gap-6 p-6 xl:grid-cols-2">
                <section className="rounded-lg border p-6">
                    <Heading
                        title="本日の出勤者"
                        description={`${formatDay(today)} / 勤務中 ${working}人`}
                    />
                    {attendances.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            まだ出勤した人はいません。
                        </p>
                    ) : (
                        <ul className="divide-y text-sm">
                            {attendances.map((row) => (
                                <li
                                    key={row.id}
                                    className="flex items-center justify-between gap-3 py-2"
                                >
                                    <span className="font-medium">
                                        {row.name}
                                    </span>
                                    <span className="flex items-center gap-3 tabular-nums">
                                        {row.clock_in}〜{row.clock_out}
                                        <Badge
                                            variant={
                                                row.clock_out === null
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                        >
                                            {row.clock_out === null
                                                ? '勤務中'
                                                : '退勤済み'}
                                        </Badge>
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <div className="space-y-6">
                    <section className="flex items-center justify-between gap-4 rounded-lg border p-6">
                        <div>
                            <h2 className="font-medium">
                                未処理の打刻修正申請
                            </h2>
                            <p className="mt-1 text-3xl font-semibold tabular-nums">
                                {pendingCorrections}
                                <span className="ml-1 text-base font-normal">
                                    件
                                </span>
                            </p>
                        </div>
                        <Button
                            variant={
                                pendingCorrections > 0 ? 'default' : 'outline'
                            }
                            asChild
                        >
                            <Link href={reviewsIndex()}>申請を確認する</Link>
                        </Button>
                    </section>

                    <section className="rounded-lg border p-6">
                        <Heading
                            title="人員不足"
                            description="必要人数に足りない時間の合計です"
                        />
                        <div className="space-y-6">
                            {weeks.map((week) => (
                                <div key={week.start} className="space-y-2">
                                    <div className="flex items-center justify-between gap-3 text-sm">
                                        <span className="flex items-center gap-2 font-medium">
                                            {week.label}
                                            <Badge variant="outline">
                                                {week.is_published
                                                    ? '公開済み'
                                                    : '下書き'}
                                            </Badge>
                                        </span>
                                        <Link
                                            href={shiftBoard(week.start)}
                                            className="underline underline-offset-4"
                                        >
                                            合計{week.shortage_hours}時間
                                        </Link>
                                    </div>
                                    <ul className="grid grid-cols-7 gap-1 text-center text-xs">
                                        {week.days.map((day) => (
                                            <li
                                                key={day.date}
                                                className={cn(
                                                    'rounded-md border px-1 py-2',
                                                    day.shortage_hours > 0 &&
                                                        'border-red-600 bg-red-50 text-red-900 dark:bg-red-950 dark:text-red-100',
                                                )}
                                            >
                                                <span className="block whitespace-nowrap">
                                                    {formatDay(
                                                        day.date,
                                                    ).replace(/^.*?月/, '')}
                                                </span>
                                                <span className="block font-medium tabular-nums">
                                                    {day.shortage_hours}時間
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            ))}
                        </div>
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}
