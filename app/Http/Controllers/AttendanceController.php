<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\WorkTimeCalculator;
use App\Support\WorkTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** 自分の勤怠履歴。ログインしている本人の記録だけを返す。 */
class AttendanceController extends Controller
{
    public function index(Request $request, WorkTimeCalculator $calculator, ?string $month = null): Response
    {
        $first = $this->parseMonth($month);
        $rows = $request->user()->attendances()
            ->whereBetween('work_date', [$first->toDateString(), $first->endOfMonth()->toDateString()])
            ->orderBy('clock_in_at')->get()
            ->map(fn (Attendance $attendance): array => [
                'attendance' => $attendance,
                'time' => $attendance->clock_out_at === null ? null : $calculator->calculate($attendance->clock_in_at, $attendance->clock_out_at),
            ]);
        $times = $rows->pluck('time')->filter();

        return Inertia::render('attendances/index', [
            'month' => [
                'label' => $first->isoFormat('YYYY年M月'),
                'previous' => $first->subMonth()->format('Y-m'),
                'next' => $first->addMonth()->format('Y-m'),
            ],
            'attendances' => $rows->map(fn (array $row): array => [
                'id' => $row['attendance']->id,
                'work_date' => $row['attendance']->work_date->toDateString(),
                'clock_in' => $row['attendance']->clock_in_at->format('H:i'),
                'clock_out' => $row['attendance']->clock_out_at?->format('H:i'),
                'is_next_day' => $row['attendance']->clock_out_at?->isSameDay($row['attendance']->clock_in_at) === false,
                'break' => $row['time']?->break,
                'worked' => $row['time']?->worked(),
                'night' => $row['time']?->night,
            ]),
            'total' => [
                'worked' => $times->sum(fn (WorkTime $time): int => $time->worked()),
                'night' => $times->sum(fn (WorkTime $time): int => $time->night),
            ],
        ]);
    }

    private function parseMonth(?string $month): CarbonImmutable
    {
        if ($month === null) {
            return CarbonImmutable::today()->startOfMonth();
        }

        abort_unless(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1, 404);

        return CarbonImmutable::parse($month.'-01');
    }
}
