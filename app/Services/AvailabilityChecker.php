<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/** シフトが、提出された希望の時間帯に収まっているかを調べる。 */
class AvailabilityChecker
{
    /**
     * @param  array{start_at: CarbonImmutable, end_at: CarbonImmutable, ...}  $shift
     * @param  list<array{start_at: CarbonImmutable, end_at: CarbonImmutable}>  $availabilities
     */
    public function covers(array $shift, array $availabilities): bool
    {
        usort($availabilities, fn (array $a, array $b): int => $a['start_at'] <=> $b['start_at']);
        $coveredUntil = $shift['start_at'];

        // 10:00〜14:00 と 14:00〜18:00 のように続く希望は、つながった時間帯として扱う
        foreach ($availabilities as $slot) {
            if ($slot['start_at'] <= $coveredUntil && $slot['end_at'] > $coveredUntil) {
                $coveredUntil = $slot['end_at'];
            }
        }

        return $coveredUntil >= $shift['end_at'];
    }
}
