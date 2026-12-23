<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/** 曜日×1時間ごとの必要人数と、配置人数を比べる。 */
class StaffingCalculator
{
    /**
     * 不足時間の合計は「足りない人数 × 1時間」の合計（2人足りない時間帯は 2 時間と数える）。
     *
     * @param  array<int, array<int, int>>  $requirements  [曜日 0〜6（0 = 日曜）][時 0〜23] => 必要人数
     * @param  list<array{start_at: CarbonImmutable, end_at: CarbonImmutable, ...}>  $shifts  前の週から日をまたぐ勤務も含める
     * @return array{days: list<array{date: string, hours: list<array{required: int, placed: int}>}>, shortage_hours: int}
     */
    public function calculate(CarbonImmutable $monday, array $requirements, array $shifts): array
    {
        $days = [];
        $shortage = 0;

        foreach (range(0, 6) as $offset) {
            $date = $monday->addDays($offset);
            $hours = [];

            foreach (range(0, 23) as $hour) {
                $required = $requirements[$date->dayOfWeek][$hour] ?? 0;
                $placed = $this->headcount($date->setTime($hour, 0), $shifts);
                $shortage += max(0, $required - $placed);
                $hours[] = ['required' => $required, 'placed' => $placed];
            }

            $days[] = ['date' => $date->toDateString(), 'hours' => $hours];
        }

        return ['days' => $days, 'shortage_hours' => $shortage];
    }

    /**
     * その1時間で、もっとも人が少ない瞬間の人数。
     *
     * 途中から出勤する人を1人と数えると、人がいない時間を見落とす。
     * 一方、途中で交代して人数が保たれている場合は、不足とみなさない。
     *
     * @param  list<array{start_at: CarbonImmutable, end_at: CarbonImmutable, ...}>  $shifts
     */
    private function headcount(CarbonImmutable $from, array $shifts): int
    {
        $to = $from->addHour();
        $working = array_filter($shifts, fn (array $s): bool => $s['start_at'] < $to && $s['end_at'] > $from);

        // 人数が減るのは、時間帯の始まりか、誰かの退勤の瞬間だけ
        $moments = [$from];
        foreach ($working as $shift) {
            if ($shift['end_at'] < $to) {
                $moments[] = $shift['end_at'];
            }
        }

        return min(array_map(
            fn (CarbonImmutable $at): int => count(array_filter($working, fn (array $s): bool => $s['start_at'] <= $at && $s['end_at'] > $at)),
            $moments,
        ));
    }
}
