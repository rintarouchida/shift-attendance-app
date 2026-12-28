import { Head, router, usePage } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import FlashMessage from '@/components/flash-message';
import InputError from '@/components/input-error';
import PeriodNavigation from '@/components/period-navigation';
import ShiftCellDialog from '@/components/shift-cell-dialog';
import StaffingTable from '@/components/staffing-table';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import AppLayout from '@/layouts/app-layout';
import { formatDay, formatTimeRange } from '@/lib/dates';
import { postJson, ValidationError } from '@/lib/http';
import { ROLE_LABELS } from '@/lib/roles';
import { cn } from '@/lib/utils';
import { preview, show, update } from '@/routes/shift-board';
import type {
    BoardAnalysis,
    BoardShift,
    BoardStaff,
    BreadcrumbItem,
} from '@/types';

type Props = {
    week: {
        start: string;
        label: string;
        previous: string;
        next: string;
        is_published: boolean;
        is_accepting: boolean;
        is_past: boolean;
    };
    version: string;
    staff: BoardStaff[];
    shifts: BoardShift[];
    analysis: BoardAnalysis;
};

type Cell = { staff: BoardStaff; date: string };

const breadcrumbs: BreadcrumbItem[] = [{ title: 'シフト作成', href: show() }];

export default function ShiftBoardShow(props: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`シフト作成 ${props.week.label}`} />
            {/* 保存や週の移動で内容が変わったら、入力中の状態を作り直す */}
            <Board key={`${props.week.start}:${props.version}`} {...props} />
        </AppLayout>
    );
}

function Board({ week, version, staff, shifts: saved, analysis }: Props) {
    const [shifts, setShifts] = useState(saved);
    const [result, setResult] = useState(analysis);
    // ほかの人の更新で作り直されたときも、保存できなかった理由を残す
    const pageErrors = usePage().props.errors;
    const [errors, setErrors] = useState<string[]>(() =>
        Object.values(pageErrors),
    );
    const [cell, setCell] = useState<Cell | null>(null);
    const [confirming, setConfirming] = useState(false);
    const [processing, setProcessing] = useState(false);
    const request = useRef<AbortController | null>(null);

    const isDirty = shifts !== saved;
    const days = result.staffing.days.map((day) => day.date);
    const shortage = result.staffing.shortage_hours;

    useEffect(() => {
        if (!isDirty) {
            return;
        }

        const warn = (event: BeforeUnloadEvent) => event.preventDefault();
        window.addEventListener('beforeunload', warn);
        const removeListener = router.on('before', (event) => {
            const { method, prefetch } = event.detail.visit;

            if (method === 'get' && !prefetch) {
                return window.confirm(
                    '保存していない変更があります。保存せずに移動しますか？',
                );
            }
        });

        return () => {
            window.removeEventListener('beforeunload', warn);
            removeListener();
        };
    }, [isDirty]);

    const change = async (next: BoardShift[]) => {
        setShifts(next);
        request.current?.abort();
        const controller = new AbortController();
        request.current = controller;

        try {
            const data = await postJson<BoardAnalysis>(
                preview(week.start).url,
                { version, shifts: next },
                controller.signal,
            );
            setResult(data);
            setErrors([]);
        } catch (error) {
            if (controller.signal.aborted) {
                return;
            }

            // 位置で対応づけているため、計算できなかったときは古い印を残さない
            setResult((current) => ({ ...current, outside: [] }));
            setErrors(
                error instanceof ValidationError
                    ? error.messages
                    : [
                          '人手が足りない時間を計算できませんでした。インターネットにつながっているか確認してください。',
                      ],
            );
        }
    };

    const applyCell = (rows: BoardShift[]) => {
        if (cell === null) {
            return;
        }

        void change([
            ...shifts.filter(
                (shift) =>
                    shift.user_id !== cell.staff.id || shift.date !== cell.date,
            ),
            ...rows,
        ]);
        setCell(null);
    };

    const save = (publish: boolean) => {
        router.put(
            update(week.start).url,
            { version, shifts, publish },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (next) => setErrors(Object.values(next)),
                onSuccess: () => setErrors([]),
            },
        );
        setConfirming(false);
    };

    return (
        <div className="space-y-6 p-6">
            <FlashMessage />

            <div className="flex flex-wrap items-center gap-4">
                <PeriodNavigation
                    label={week.label}
                    previous={show(week.previous)}
                    next={show(week.next)}
                />
                <Badge variant={week.is_published ? 'default' : 'outline'}>
                    {week.is_published ? '公開済み' : '下書き'}
                </Badge>
                {isDirty && (
                    <span className="text-sm text-amber-700 dark:text-amber-400">
                        保存していない変更があります
                    </span>
                )}
                {!week.is_past && (
                    <div className="ml-auto flex gap-2">
                        {week.is_published ? (
                            <Button
                                disabled={processing || !isDirty}
                                onClick={() => save(false)}
                            >
                                変更を保存してメールで知らせる
                            </Button>
                        ) : (
                            <>
                                <Button
                                    variant="outline"
                                    disabled={processing || !isDirty}
                                    onClick={() => save(false)}
                                >
                                    下書き保存
                                </Button>
                                <Button
                                    disabled={processing || shifts.length === 0}
                                    onClick={() => setConfirming(true)}
                                >
                                    公開する
                                </Button>
                            </>
                        )}
                    </div>
                )}
            </div>

            {errors.map((message) => (
                <InputError key={message} role="alert" message={message} />
            ))}

            <section className="space-y-2">
                <p
                    className={cn(
                        'flex items-center gap-2 text-sm font-medium',
                        shortage > 0 && 'text-red-600 dark:text-red-400',
                    )}
                >
                    {shortage > 0 && <TriangleAlert className="size-4" />}
                    {shortage > 0
                        ? `人手が足りない時間：合計 ${shortage}時間`
                        : '人手は足りています'}
                </p>
                <StaffingTable staffing={result.staffing} />
            </section>

            <section className="space-y-2">
                <p className="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
                    <span>
                        <span className="mr-1 inline-block size-3 rounded-sm bg-emerald-100 align-middle dark:bg-emerald-950" />
                        提出された希望
                    </span>
                    <span>
                        <span className="mr-1 inline-block size-3 rounded-sm bg-amber-500 align-middle" />
                        希望していない時間に入れたシフト
                    </span>
                    {!week.is_past && <span>マスを押すと入力できます</span>}
                </p>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full table-fixed text-sm">
                        <thead className="bg-muted/50 text-muted-foreground">
                            <tr>
                                <th className="w-32 px-3 py-2 text-left font-medium">
                                    氏名
                                </th>
                                {days.map((date) => (
                                    <th
                                        key={date}
                                        className="w-28 px-1 py-2 text-xs font-medium"
                                    >
                                        {formatDay(date)}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {staff.map((person) => (
                                <tr key={person.id}>
                                    <th className="px-3 py-2 text-left align-top font-medium">
                                        {person.name}
                                        <span className="mt-0.5 block text-xs font-normal text-muted-foreground">
                                            {!person.is_active
                                                ? '利用停止中'
                                                : person.has_submitted === false
                                                  ? '希望未提出'
                                                  : person.role !== 'staff' &&
                                                    ROLE_LABELS[person.role]}
                                        </span>
                                    </th>
                                    {days.map((date) => (
                                        <BoardCell
                                            key={date}
                                            label={`${person.name} ${formatDay(date)}`}
                                            disabled={week.is_past}
                                            wishes={person.availabilities.filter(
                                                (slot) => slot.date === date,
                                            )}
                                            shifts={shifts
                                                .map((shift, position) => ({
                                                    ...shift,
                                                    is_outside:
                                                        result.outside.includes(
                                                            position,
                                                        ),
                                                }))
                                                .filter(
                                                    (shift) =>
                                                        shift.user_id ===
                                                            person.id &&
                                                        shift.date === date,
                                                )}
                                            onClick={() =>
                                                setCell({ staff: person, date })
                                            }
                                        />
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>

            {cell && (
                <ShiftCellDialog
                    staff={cell.staff}
                    date={cell.date}
                    shifts={shifts.filter(
                        (shift) =>
                            shift.user_id === cell.staff.id &&
                            shift.date === cell.date,
                    )}
                    onApply={applyCell}
                    onClose={() => setCell(null)}
                />
            )}

            <Dialog open={confirming} onOpenChange={setConfirming}>
                <DialogContent>
                    <DialogTitle>
                        {week.label}のシフトを公開しますか？
                    </DialogTitle>
                    <DialogDescription>
                        シフトに入っている人へメールで知らせます。公開したあとは下書きに戻せませんが、内容は変更できます。
                    </DialogDescription>
                    <ul className="list-disc space-y-1 pl-5 text-sm text-red-600 dark:text-red-400">
                        {shortage > 0 && (
                            <li>
                                人手が足りない時間が、合計 {shortage}
                                時間あります
                            </li>
                        )}
                        {week.is_accepting && (
                            <li>
                                シフト希望の受付中です。公開すると受付を終了します
                            </li>
                        )}
                    </ul>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button variant="outline">キャンセル</Button>
                        </DialogClose>
                        <Button onClick={() => save(true)}>公開する</Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

type BoardCellProps = {
    label: string;
    disabled: boolean;
    wishes: { start: string; end: string }[];
    shifts: (BoardShift & { is_outside: boolean })[];
    onClick: () => void;
};

function BoardCell({
    label,
    disabled,
    wishes,
    shifts,
    onClick,
}: BoardCellProps) {
    return (
        <td className="h-px p-0.5 align-top">
            <button
                type="button"
                aria-label={`${label}のシフトを入力`}
                disabled={disabled}
                onClick={onClick}
                className={cn(
                    'flex h-full min-h-14 w-full flex-col gap-1 rounded p-1 text-left text-xs tabular-nums enabled:hover:ring-2 enabled:hover:ring-ring',
                    wishes.length > 0 && 'bg-emerald-100 dark:bg-emerald-950',
                )}
            >
                {wishes.map((wish) => (
                    <span
                        key={wish.start}
                        className="text-[11px] text-emerald-800 dark:text-emerald-300"
                    >
                        {formatTimeRange(wish.start, wish.end)}
                    </span>
                ))}
                {shifts.map((shift) => (
                    <span
                        key={`${shift.id}-${shift.start}`}
                        title={
                            shift.is_outside
                                ? '希望していない時間です'
                                : undefined
                        }
                        className={cn(
                            'rounded px-1 py-0.5 text-[11px] font-medium',
                            shift.is_outside
                                ? 'bg-amber-500 text-black'
                                : 'bg-primary text-primary-foreground',
                        )}
                    >
                        {formatTimeRange(shift.start, shift.end)}
                        {shift.is_outside && (
                            <span className="sr-only">
                                （希望していない時間）
                            </span>
                        )}
                    </span>
                ))}
            </button>
        </td>
    );
}
