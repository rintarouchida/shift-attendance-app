import { Head } from '@inertiajs/react';
import PeriodNavigation from '@/components/period-navigation';
import AppLayout from '@/layouts/app-layout';
import { formatDay, formatTimeRange } from '@/lib/dates';
import { cn } from '@/lib/utils';
import { index } from '@/routes/shifts';
import type { BreadcrumbItem } from '@/types';

type ShiftRow = {
    id: number;
    name: string;
    start: string;
    end: string;
    is_mine: boolean;
};

type Props = {
    week: {
        label: string;
        previous: string;
        next: string;
        is_published: boolean;
    };
    days: { date: string; is_today: boolean; shifts: ShiftRow[] }[];
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'シフト', href: index() }];

export default function ShiftsIndex({ week, days }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`シフト ${week.label}`} />

            <div className="space-y-6 p-4">
                <PeriodNavigation
                    label={week.label}
                    previous={index(week.previous)}
                    next={index(week.next)}
                />

                {week.is_published ? (
                    <ul className="grid gap-3 xl:grid-cols-7">
                        {days.map((day) => (
                            <li
                                key={day.date}
                                className={cn(
                                    'rounded-lg border p-3 xl:p-2',
                                    day.is_today && 'border-primary',
                                )}
                            >
                                <h3 className="mb-2 text-sm font-medium xl:text-xs">
                                    {formatDay(day.date)}
                                    {day.is_today && (
                                        <span className="ml-2 text-xs text-muted-foreground xl:ml-1">
                                            今日
                                        </span>
                                    )}
                                </h3>
                                {day.shifts.length === 0 && (
                                    <p className="text-sm text-muted-foreground">
                                        シフトなし
                                    </p>
                                )}
                                <ul className="space-y-1">
                                    {day.shifts.map((shift) => (
                                        <li
                                            key={shift.id}
                                            className={cn(
                                                'flex justify-between gap-2 rounded-md px-2 py-1.5 text-sm xl:flex-col xl:gap-0 xl:px-1.5 xl:text-xs',
                                                shift.is_mine
                                                    ? 'bg-primary font-medium text-primary-foreground'
                                                    : 'bg-muted/50',
                                            )}
                                        >
                                            <span>
                                                {shift.name}
                                                {shift.is_mine && (
                                                    <span className="ml-1 text-xs xl:sr-only">
                                                        （自分）
                                                    </span>
                                                )}
                                            </span>
                                            <span className="whitespace-nowrap tabular-nums">
                                                {formatTimeRange(
                                                    shift.start,
                                                    shift.end,
                                                )}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="rounded-lg border p-6 text-sm text-muted-foreground">
                        この週のシフトは、まだ公開されていません。
                    </p>
                )}
            </div>
        </AppLayout>
    );
}
