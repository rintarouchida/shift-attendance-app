<?php

namespace App\Http\Controllers;

use App\Enums\CorrectionStatus;
use App\Enums\ShiftWeekStatus;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Shift;
use App\Models\ShiftWeek;
use App\Models\User;
use App\Services\PunchClock;
use App\Services\ShiftBoard;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** ログイン後の最初の画面。管理者にはダッシュボード、スタッフにはマイページを表示する。 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ShiftBoard $board): Response
    {
        return $request->user()->can('reviewAny', AttendanceCorrection::class)
            ? $this->admin($board)
            : $this->staff($request->user());
    }

    private function admin(ShiftBoard $board): Response
    {
        $today = CarbonImmutable::today();
        $monday = $today->startOfWeek(CarbonImmutable::MONDAY);

        return Inertia::render('dashboard', [
            'today' => $today->toDateString(),
            // 前の日から続いている勤務中の人も含める。退勤忘れは含めない
            'attendances' => Attendance::with('user')
                ->where(fn (Builder $query) => $query->where('work_date', $today->toDateString())
                    ->orWhere(fn (Builder $open) => $open->whereNull('clock_out_at')
                        ->where('clock_in_at', '>', now()->subHours(PunchClock::FORGOTTEN_AFTER_HOURS))))
                ->orderBy('clock_in_at')->get()
                ->map(fn (Attendance $attendance): array => [
                    'id' => $attendance->id,
                    'name' => $attendance->user->name,
                    'clock_in' => $attendance->clock_in_at->format('H:i'),
                    'clock_out' => $attendance->clock_out_at?->format('H:i'),
                ]),
            'pendingCorrections' => AttendanceCorrection::where('status', CorrectionStatus::Pending)->count(),
            'weeks' => array_map(function (CarbonImmutable $start) use ($board): array {
                $week = ShiftWeek::where('week_start_date', $start->toDateString())->first();
                $staffing = $board->staffing($start, $week);

                return [
                    'start' => $start->toDateString(),
                    'label' => ShiftWeek::label($start),
                    'is_published' => $week?->status === ShiftWeekStatus::Published,
                    'shortage_hours' => $staffing['shortage_hours'],
                    'days' => array_map(fn (array $day): array => [
                        'date' => $day['date'],
                        'shortage_hours' => array_sum(array_map(fn (array $hour): int => max(0, $hour['required'] - $hour['placed']), $day['hours'])),
                    ], $staffing['days']),
                ];
            }, [$monday, $monday->addWeek()]),
        ]);
    }

    private function staff(User $user): Response
    {
        $monday = CarbonImmutable::today()->startOfWeek(CarbonImmutable::MONDAY);
        $week = ShiftWeek::where('week_start_date', $monday->toDateString())->where('status', ShiftWeekStatus::Published)->first();

        return Inertia::render('my-page', [
            'week' => ['label' => ShiftWeek::label($monday), 'is_published' => $week !== null],
            'shifts' => $week?->shifts()->whereBelongsTo($user)->orderBy('start_at')->get()
                ->map(fn (Shift $shift): array => [
                    'id' => $shift->id,
                    'date' => $shift->start_at->toDateString(),
                    'start' => $shift->start_at->format('H:i'),
                    'end' => $shift->end_at->format('H:i'),
                    'is_today' => $shift->start_at->isToday(),
                ]) ?? [],
            'corrections' => $user->attendanceCorrections()->with('attendance')->latest('id')->limit(5)->get()
                ->map(fn (AttendanceCorrection $correction): array => $correction->summary()),
        ]);
    }
}
