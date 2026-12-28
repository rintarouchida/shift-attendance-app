import { formatDay } from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { BoardAnalysis } from '@/types';

/** 1時間ごとの「配置人数/必要人数」。不足している時間帯を赤で示す。 */
export default function StaffingTable({
    staffing,
}: {
    staffing: BoardAnalysis['staffing'];
}) {
    const hours = Array.from({ length: 24 }, (_, hour) => hour).filter((hour) =>
        staffing.days.some(
            (day) => day.hours[hour].required > 0 || day.hours[hour].placed > 0,
        ),
    );

    if (hours.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                必要な人数とシフトが、まだ登録されていません。
            </p>
        );
    }

    return (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full text-center text-xs tabular-nums">
                <thead className="bg-muted/50 text-muted-foreground">
                    <tr>
                        <th className="px-3 py-1.5 text-left font-medium">
                            入る人数/必要な人数
                        </th>
                        {hours.map((hour) => (
                            <th key={hour} className="py-1.5 font-medium">
                                {hour}時
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {staffing.days.map((day) => (
                        <tr key={day.date}>
                            <th className="px-3 py-1.5 text-left font-medium whitespace-nowrap">
                                {formatDay(day.date)}
                            </th>
                            {hours.map((hour) => {
                                const { required, placed } = day.hours[hour];
                                const short = placed < required;

                                return (
                                    <td
                                        key={hour}
                                        title={
                                            short
                                                ? `${required - placed}人不足`
                                                : undefined
                                        }
                                        className={cn(
                                            'px-1 py-1.5',
                                            short &&
                                                'bg-red-600 font-semibold text-white',
                                            required === 0 &&
                                                placed === 0 &&
                                                'text-muted-foreground/40',
                                        )}
                                    >
                                        {placed}/{required}
                                    </td>
                                );
                            })}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
