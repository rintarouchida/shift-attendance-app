import { Plus, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { formatDay, formatTimeRange } from '@/lib/dates';
import type { BoardShift, BoardStaff } from '@/types';

type Props = {
    staff: BoardStaff;
    date: string;
    shifts: BoardShift[];
    onApply: (shifts: BoardShift[]) => void;
    onClose: () => void;
};

/** 1人の1日分のシフトを、時刻で入力する。 */
export default function ShiftCellDialog({
    staff,
    date,
    shifts,
    onApply,
    onClose,
}: Props) {
    const wishes = staff.availabilities.filter((slot) => slot.date === date);
    const newRow = (index: number): BoardShift => ({
        id: null,
        user_id: staff.id,
        date,
        // 希望が出ていれば、その時間帯を最初の値にする
        start: wishes[index]?.start ?? '',
        end: wishes[index]?.end ?? '',
    });
    const [rows, setRows] = useState<BoardShift[]>(
        shifts.length > 0 ? shifts : [newRow(0)],
    );

    const setTime = (position: number, key: 'start' | 'end', value: string) => {
        setRows(
            rows.map((row, i) =>
                i === position ? { ...row, [key]: value } : row,
            ),
        );
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        onApply(rows);
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <DialogTitle>
                    {staff.name} {formatDay(date)}
                </DialogTitle>
                <DialogDescription>
                    {staff.has_submitted === null
                        ? 'シフト希望を出さない人（店長・オーナー）です。'
                        : !staff.has_submitted
                          ? '希望は未提出です。'
                          : wishes.length === 0
                            ? '希望：この日は出勤できません。'
                            : `希望：${wishes
                                  .map((w) => formatTimeRange(w.start, w.end))
                                  .join('、')}`}
                </DialogDescription>

                <form onSubmit={submit} className="space-y-4">
                    {rows.map((row, position) => (
                        <div key={position}>
                            <div className="flex items-center gap-2">
                                <Input
                                    type="time"
                                    required
                                    aria-label="開始時刻"
                                    value={row.start}
                                    onChange={(e) =>
                                        setTime(
                                            position,
                                            'start',
                                            e.target.value,
                                        )
                                    }
                                />
                                <span>〜</span>
                                <Input
                                    type="time"
                                    required
                                    aria-label="終了時刻"
                                    value={row.end}
                                    onChange={(e) =>
                                        setTime(position, 'end', e.target.value)
                                    }
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label="このシフトを削除"
                                    onClick={() =>
                                        setRows(
                                            rows.filter(
                                                (_, i) => i !== position,
                                            ),
                                        )
                                    }
                                >
                                    <X />
                                </Button>
                            </div>
                            {row.start && row.end && row.end < row.start && (
                                <p className="mt-1 text-xs text-muted-foreground">
                                    翌日 {row.end} まで
                                </p>
                            )}
                        </div>
                    ))}
                    {rows.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            この日のシフトはなくなります。
                        </p>
                    )}
                    {staff.is_active && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                setRows([...rows, newRow(rows.length)])
                            }
                        >
                            <Plus />
                            シフトを追加
                        </Button>
                    )}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            キャンセル
                        </Button>
                        <Button type="submit">シフト表に入れる</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
