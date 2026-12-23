<?php

namespace App\Services;

use App\Models\HourlyWage;
use App\Support\WorkTime;
use Carbon\CarbonInterface;

/** 概算給与の計算。目安であり、正式な給与計算には使わない。 */
class PayrollCalculator
{
    /**
     * 勤務日の時点で適用されている時給。まだ適用が始まっていなければ null。
     *
     * @param  iterable<HourlyWage>  $wages
     */
    public function wageOn(iterable $wages, CarbonInterface $workDate): ?int
    {
        return collect($wages)
            ->filter(fn (HourlyWage $wage): bool => $wage->effective_from->toDateString() <= $workDate->toDateString())
            ->sortByDesc(fn (HourlyWage $wage): string => $wage->effective_from->toDateString())
            ->first()?->amount;
    }

    /**
     * 期間の合計額。1円未満は、勤務ごとではなく合計で四捨五入する。
     *
     * @param  iterable<array{time: WorkTime, wage: int}>  $works
     */
    public function total(iterable $works): int
    {
        // 小数の誤差を避けるため、240分の1円（1/60時間 × 割増の1/4）を単位に整数で足す
        $units = 0;

        foreach ($works as ['time' => $time, 'wage' => $wage]) {
            $units += $wage * (4 * $time->regular + 5 * $time->night);
        }

        return intdiv($units + 120, 240);
    }
}
