<?php

namespace App\Services;

use App\Models\Shift;
use App\Models\ShiftWeek;
use App\Models\StaffingRequirement;
use Carbon\CarbonImmutable;

/** シフト作成ボードの注意表示（人員不足と、希望の外への配置）をまとめて求める。 */
class ShiftBoard
{
    public function __construct(
        private StaffingCalculator $staffing,
        private AvailabilityChecker $availability,
    ) {}

    /**
     * @param  list<array{user_id: int, start_at: CarbonImmutable, end_at: CarbonImmutable, ...}>  $shifts
     * @return array{staffing: array{days: list<array{date: string, hours: list<array{required: int, placed: int}>}>, shortage_hours: int}, outside: list<int>}
     */
    public function analyze(CarbonImmutable $monday, ?ShiftWeek $week, array $shifts): array
    {
        return [
            'staffing' => $this->calculateStaffing($monday, $shifts),
            'outside' => $this->outside($week, $shifts),
        ];
    }

    /**
     * 保存済みのシフトでの人員不足。
     *
     * @return array{days: list<array{date: string, hours: list<array{required: int, placed: int}>}>, shortage_hours: int}
     */
    public function staffing(CarbonImmutable $monday, ?ShiftWeek $week): array
    {
        return $this->calculateStaffing($monday, array_values($week?->shifts()->get()
            ->map(fn (Shift $shift): array => ['start_at' => $shift->start_at, 'end_at' => $shift->end_at])->all() ?? []));
    }

    /**
     * @param  list<array{start_at: CarbonImmutable, end_at: CarbonImmutable, ...}>  $shifts
     * @return array{days: list<array{date: string, hours: list<array{required: int, placed: int}>}>, shortage_hours: int}
     */
    private function calculateStaffing(CarbonImmutable $monday, array $shifts): array
    {
        $requirements = [];
        foreach (StaffingRequirement::all() as $row) {
            $requirements[$row->day_of_week][$row->hour] = $row->required_count;
        }

        // 前の週の日曜から月曜の朝まで続く勤務も、月曜の配置人数に数える
        $carriedOver = Shift::where('start_at', '<', $monday)->where('end_at', '>', $monday)->get()
            ->map(fn (Shift $shift): array => ['start_at' => $shift->start_at, 'end_at' => $shift->end_at])
            ->values()->all();

        return $this->staffing->calculate($monday, $requirements, [...$carriedOver, ...$shifts]);
    }

    /**
     * 希望の外に入れたシフトの添字。希望を提出していない人は対象にしない。
     *
     * @param  list<array{user_id: int, start_at: CarbonImmutable, end_at: CarbonImmutable, ...}>  $shifts
     * @return list<int>
     */
    private function outside(?ShiftWeek $week, array $shifts): array
    {
        if ($week === null) {
            return [];
        }

        $submitted = $week->submissions()->pluck('user_id')->all();
        $slots = [];
        foreach ($week->availabilities()->get() as $slot) {
            $slots[$slot->user_id][] = ['start_at' => $slot->start_at, 'end_at' => $slot->end_at];
        }

        $outside = [];
        foreach ($shifts as $index => $shift) {
            if (in_array($shift['user_id'], $submitted, true)
                && ! $this->availability->covers($shift, $slots[$shift['user_id']] ?? [])) {
                $outside[] = $index;
            }
        }

        return $outside;
    }
}
