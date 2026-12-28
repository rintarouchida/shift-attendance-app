import { Head, useForm } from '@inertiajs/react';
import FlashMessage from '@/components/flash-message';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { edit, update } from '@/routes/staffing-requirements';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: '必要な人数', href: edit() }];

const DAY_NAMES = ['日', '月', '火', '水', '木', '金', '土'];
/** 画面では月曜始まりで並べる（値は 0 = 日曜） */
const DAY_ORDER = [1, 2, 3, 4, 5, 6, 0];
const HOURS = Array.from({ length: 24 }, (_, hour) => hour);

type Props = { counts: number[][] };

export default function StaffingRequirementsEdit({ counts }: Props) {
    // 入力中の空欄を扱えるよう、文字列で持つ
    const form = useForm({ counts: counts.map((row) => row.map(String)) });

    const setCount = (day: number, hour: number, value: string) => {
        form.setData(
            'counts',
            form.data.counts.map((row, d) =>
                d === day ? row.map((c, h) => (h === hour ? value : c)) : row,
            ),
        );
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            counts: data.counts.map((row) => row.map((c) => Number(c))),
        }));
        form.put(update().url, { preserveScroll: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="必要な人数" />

            <form onSubmit={submit} className="space-y-6 p-6">
                <FlashMessage />
                <Heading
                    title="必要な人数"
                    description="曜日と時間帯ごとに、店に必要な人数を入力します。人が足りない時間帯は、「シフト作成」の画面で赤く表示されます"
                />

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-center text-sm">
                        <thead className="bg-muted/50 text-muted-foreground">
                            <tr>
                                <th className="px-3 py-2 font-medium whitespace-nowrap">
                                    曜日
                                </th>
                                {HOURS.map((hour) => (
                                    <th
                                        key={hour}
                                        className="py-2 text-xs font-medium tabular-nums"
                                    >
                                        {hour}時
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {DAY_ORDER.map((day) => (
                                <tr key={day}>
                                    <th className="px-3 py-2 font-medium">
                                        {DAY_NAMES[day]}
                                    </th>
                                    {HOURS.map((hour) => {
                                        const value =
                                            form.data.counts[day][hour];

                                        return (
                                            <td key={hour} className="p-0.5">
                                                <input
                                                    inputMode="numeric"
                                                    pattern="[0-9]{1,2}"
                                                    title="0〜99の整数"
                                                    required
                                                    maxLength={2}
                                                    aria-label={`${DAY_NAMES[day]}曜 ${hour}時の必要な人数`}
                                                    className={cn(
                                                        'h-9 w-full min-w-8 rounded border bg-background text-center tabular-nums',
                                                        value === '0' &&
                                                            'text-muted-foreground/50',
                                                    )}
                                                    value={value}
                                                    onFocus={(e) =>
                                                        e.target.select()
                                                    }
                                                    onChange={(e) =>
                                                        setCount(
                                                            day,
                                                            hour,
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <InputError message={Object.values(form.errors)[0]} />
                <Button type="submit" disabled={form.processing}>
                    保存する
                </Button>
            </form>
        </AppLayout>
    );
}
