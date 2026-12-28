import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatDay } from '@/lib/dates';
import { create, index, store } from '@/routes/corrections';
import type { BreadcrumbItem } from '@/types';

type Props = {
    /** 打刻がない日の申請では null */
    attendance: {
        id: number;
        date: string;
        start: string;
        end: string | null;
    } | null;
    today: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: '出退勤の修正申請', href: index() },
    { title: '新しい申請', href: create() },
];

export default function CorrectionsCreate({ attendance, today }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="出退勤の修正申請" />

            <div className="max-w-md space-y-6 p-4">
                <Heading
                    title={
                        attendance ? '出退勤の時刻を直す' : '記録がない日の申請'
                    }
                    description={
                        attendance
                            ? `今の記録：${formatDay(attendance.date)} ${attendance.start}〜${attendance.end ?? '（退勤なし）'}`
                            : '正しい出勤と退勤の時刻を入力してください'
                    }
                />

                <Form {...store.form()} className="space-y-5">
                    {({ processing, errors }) => (
                        <>
                            {attendance && (
                                <input
                                    type="hidden"
                                    name="attendance_id"
                                    value={attendance.id}
                                />
                            )}
                            <div className="grid gap-2">
                                <Label htmlFor="date">出勤した日</Label>
                                <Input
                                    id="date"
                                    type="date"
                                    name="date"
                                    max={today}
                                    defaultValue={attendance?.date ?? today}
                                    required
                                />
                                <InputError message={errors.date} />
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid content-start gap-2">
                                    <Label htmlFor="start">出勤時刻</Label>
                                    <Input
                                        id="start"
                                        type="time"
                                        name="start"
                                        defaultValue={attendance?.start}
                                        required
                                    />
                                </div>
                                <div className="grid content-start gap-2">
                                    <Label htmlFor="end">退勤時刻</Label>
                                    <Input
                                        id="end"
                                        type="time"
                                        name="end"
                                        defaultValue={attendance?.end ?? ''}
                                    />
                                </div>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                退勤が出勤より早い時刻なら、次の日に退勤したことになります。まだ勤務中のときは、退勤時刻を空のままにします。
                            </p>
                            <InputError message={errors.start} />
                            <InputError message={errors.end} />
                            <InputError message={errors.attendance_id} />
                            <div className="grid gap-2">
                                <Label htmlFor="reason">理由</Label>
                                <textarea
                                    id="reason"
                                    name="reason"
                                    rows={4}
                                    maxLength={500}
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                                    required
                                />
                                <InputError message={errors.reason} />
                            </div>
                            <Button type="submit" disabled={processing}>
                                申請する
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </AppLayout>
    );
}
