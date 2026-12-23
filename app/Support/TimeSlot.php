<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** 日付と時刻の入力を、開始・終了の日時に変換する。 */
class TimeSlot
{
    /**
     * 終了が開始より前の時間帯は、翌日までとみなす。
     *
     * @return array{start_at: CarbonImmutable, end_at: CarbonImmutable}
     */
    public static function parse(string $date, string $start, string $end): array
    {
        $startAt = CarbonImmutable::parse("{$date} {$start}");
        $endAt = CarbonImmutable::parse("{$date} {$end}");

        return ['start_at' => $startAt, 'end_at' => $endAt <= $startAt ? $endAt->addDay() : $endAt];
    }

    /**
     * ほかの時間帯と重なっているものの添字を返す。隣り合う時間帯は重なりとみなさない。
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, array{start_at: CarbonImmutable, end_at: CarbonImmutable, ...}>  $slots
     * @return list<TKey>
     */
    public static function overlapping(array $slots): array
    {
        uasort($slots, fn (array $a, array $b): int => $a['start_at'] <=> $b['start_at']);
        $previousEnd = null;
        $overlapping = [];

        foreach ($slots as $key => $slot) {
            if ($previousEnd !== null && $slot['start_at'] < $previousEnd) {
                $overlapping[] = $key;
            }

            $previousEnd = max($previousEnd, $slot['end_at']);
        }

        return $overlapping;
    }
}
