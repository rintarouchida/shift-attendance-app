import { Form, Head } from '@inertiajs/react';
import FlashMessage from '@/components/flash-message';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { index } from '@/routes/shift-weeks';
import { update } from '@/routes/shift-weeks/deadline';
import type { BreadcrumbItem } from '@/types';

type WeekRow = {
    week_start: string;
    label: string;
    deadline: string | null;
    suggested_deadline: string;
    is_open: boolean;
    is_published: boolean;
    unsubmitted: string[];
};

type Props = { staffCount: number; weeks: WeekRow[] };

const breadcrumbs: BreadcrumbItem[] = [
    { title: '希望の締め切り', href: index() },
];

function statusLabel(week: WeekRow): string {
    if (week.is_published) {
        return '公開済み';
    }

    if (week.deadline === null) {
        return '未設定';
    }

    return week.is_open ? '受付中' : '受付終了';
}

export default function ShiftWeeksIndex({ staffCount, weeks }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="希望の締め切り" />

            <div className="space-y-6 p-6">
                <FlashMessage />
                <Heading
                    title="シフト希望の締め切り"
                    description="締め切りを保存すると、その週の受付が始まります。締め切りの前日に、未提出のスタッフへメールが届きます"
                />

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted/50 text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 font-medium">
                                    対象の週
                                </th>
                                <th className="px-4 py-3 font-medium">状態</th>
                                <th className="px-4 py-3 font-medium">
                                    締め切り
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    提出状況
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {weeks.map((week) => (
                                <tr key={week.week_start} className="align-top">
                                    <td className="px-4 py-4 font-medium whitespace-nowrap">
                                        {week.label}
                                    </td>
                                    <td className="px-4 py-4">
                                        <Badge
                                            variant={
                                                week.is_open
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                        >
                                            {statusLabel(week)}
                                        </Badge>
                                    </td>
                                    <td className="px-4 py-3">
                                        <Form
                                            {...update.form(week.week_start)}
                                            options={{ preserveScroll: true }}
                                        >
                                            {({ processing, errors }) => (
                                                <>
                                                    <div className="flex gap-2">
                                                        <Input
                                                            type="datetime-local"
                                                            name="deadline"
                                                            className="w-56"
                                                            aria-label={`${week.label}の締め切り`}
                                                            defaultValue={
                                                                week.deadline ??
                                                                week.suggested_deadline
                                                            }
                                                            disabled={
                                                                week.is_published
                                                            }
                                                            required
                                                        />
                                                        <Button
                                                            type="submit"
                                                            variant="outline"
                                                            disabled={
                                                                processing ||
                                                                week.is_published
                                                            }
                                                        >
                                                            {week.deadline
                                                                ? '変更する'
                                                                : '受付を始める'}
                                                        </Button>
                                                    </div>
                                                    <InputError
                                                        className="mt-1"
                                                        message={
                                                            errors.deadline
                                                        }
                                                    />
                                                </>
                                            )}
                                        </Form>
                                    </td>
                                    <td className="px-4 py-4">
                                        {week.deadline === null ? (
                                            <span className="text-muted-foreground">
                                                受付前
                                            </span>
                                        ) : (
                                            <>
                                                <p className="tabular-nums">
                                                    {staffCount -
                                                        week.unsubmitted.length}
                                                    /{staffCount}人が提出済み
                                                </p>
                                                {week.unsubmitted.length >
                                                    0 && (
                                                    <p className="mt-1 text-muted-foreground">
                                                        未提出：
                                                        {week.unsubmitted.join(
                                                            '、',
                                                        )}
                                                    </p>
                                                )}
                                            </>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AppLayout>
    );
}
