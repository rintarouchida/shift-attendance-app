<?php

namespace App\Services;

use App\Support\WorkTime;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/** 出勤と退勤の時刻から、休憩を引いた通常時間と深夜時間を求める。 */
class WorkTimeCalculator
{
    private const NIGHT_START_HOUR = 22;

    private const NIGHT_END_HOUR = 5;

    public function calculate(CarbonImmutable $clockIn, CarbonImmutable $clockOut): WorkTime
    {
        // 1分単位で扱い、秒は切り捨てる
        $from = $clockIn->startOfMinute();
        $to = $clockOut->startOfMinute();

        if ($to < $from) {
            throw new InvalidArgumentException('退勤は出勤よりあとの時刻にしてください。');
        }

        $span = $this->minutes($from, $to);
        $night = $this->nightMinutes($from, $to);
        $regular = $span - $night;
        $break = $this->breakMinutes($span);

        // 休憩は深夜以外から先に引き、足りない分だけ深夜から引く
        $breakFromRegular = min($break, $regular);

        return new WorkTime(
            span: $span,
            break: $break,
            regular: $regular - $breakFromRegular,
            night: $night - ($break - $breakFromRegular),
        );
    }

    /** 拘束時間が6時間を超えたら45分、8時間を超えたら60分。 */
    private function breakMinutes(int $span): int
    {
        return match (true) {
            $span > 8 * 60 => 60,
            $span > 6 * 60 => 45,
            default => 0,
        };
    }

    /** 22:00〜翌5:00 と重なる時間。 */
    private function nightMinutes(CarbonImmutable $from, CarbonImmutable $to): int
    {
        $total = 0;

        // 0時台に出勤した場合は、前の日の22時から始まる深夜帯に入る
        for ($day = $from->startOfDay()->subDay(); $day < $to; $day = $day->addDay()) {
            $start = $day->setTime(self::NIGHT_START_HOUR, 0)->max($from);
            $end = $day->addDay()->setTime(self::NIGHT_END_HOUR, 0)->min($to);

            if ($start < $end) {
                $total += $this->minutes($start, $end);
            }
        }

        return $total;
    }

    private function minutes(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return intdiv($to->getTimestamp() - $from->getTimestamp(), 60);
    }
}
