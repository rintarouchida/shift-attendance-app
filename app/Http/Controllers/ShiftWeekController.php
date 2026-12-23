<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\ShiftWeekStatus;
use App\Http\Requests\Shifts\UpdateDeadlineRequest;
use App\Models\ShiftWeek;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** 週ごとの締め切りの設定と、提出状況の確認。 */
class ShiftWeekController extends Controller
{
    private const WEEKS_AHEAD = 6;

    public function index(): Response
    {
        Gate::authorize('manageDeadlines', ShiftWeek::class);

        $staff = User::where('role', Role::Staff)->where('is_active', true)->orderBy('staff_code')->get(['id', 'name']);
        $nextMonday = CarbonImmutable::today()->startOfWeek(CarbonImmutable::MONDAY)->addWeek();
        $weeks = ShiftWeek::with('submissions')->where('week_start_date', '>=', $nextMonday)->get()
            ->keyBy(fn (ShiftWeek $week): string => $week->week_start_date->toDateString());

        return Inertia::render('shift-weeks/index', [
            'staffCount' => $staff->count(),
            'weeks' => collect(range(0, self::WEEKS_AHEAD - 1))->map(function (int $offset) use ($nextMonday, $weeks, $staff): array {
                $monday = $nextMonday->addWeeks($offset);
                $week = $weeks->get($monday->toDateString());
                $deadline = $week?->submission_deadline_at;

                return [
                    'week_start' => $monday->toDateString(),
                    'label' => ShiftWeek::label($monday),
                    'deadline' => $deadline?->format('Y-m-d\TH:i'),
                    // 未設定の週には、前週の水曜 23:59 を入力欄の初期値として出す
                    'suggested_deadline' => $monday->subDays(5)->setTime(23, 59)->format('Y-m-d\TH:i'),
                    'is_open' => $week?->isAcceptingSubmissions() ?? false,
                    'is_published' => $week?->status === ShiftWeekStatus::Published,
                    'unsubmitted' => $staff->whereNotIn('id', $week?->submissions->pluck('user_id') ?? [])->pluck('name')->values(),
                ];
            }),
        ]);
    }

    public function updateDeadline(UpdateDeadlineRequest $request): RedirectResponse
    {
        $monday = $request->weekStart();
        $id = ShiftWeek::firstOrCreate(['week_start_date' => $monday->toDateString()])->id;

        // 公開の処理と重ならないよう、週の行をロックしてから判定する
        DB::transaction(function () use ($id, $request): void {
            $week = ShiftWeek::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($week->status === ShiftWeekStatus::Published) {
                throw ValidationException::withMessages(['deadline' => 'シフトを公開した週の締め切りは変更できません。']);
            }

            $week->update(['submission_deadline_at' => $request->date('deadline', 'Y-m-d\TH:i')]);
        });

        return to_route('shift-weeks.index')->with('message', ShiftWeek::label($monday).'の締め切りを保存しました。');
    }
}
