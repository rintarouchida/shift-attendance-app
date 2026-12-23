<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\ShiftWeekStatus;
use App\Http\Requests\Shifts\SaveShiftsRequest;
use App\Models\Shift;
use App\Models\ShiftAvailability;
use App\Models\ShiftWeek;
use App\Models\User;
use App\Services\SaveShifts;
use App\Services\ShiftBoard;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** シフト作成ボード。 */
class ShiftBoardController extends Controller
{
    public function __construct(private ShiftBoard $board) {}

    public function show(?string $weekStart = null): Response
    {
        Gate::authorize('manage', Shift::class);

        // 週の指定がなければ、これから作る来週を開く
        $monday = $weekStart === null
            ? CarbonImmutable::today()->startOfWeek(CarbonImmutable::MONDAY)->addWeek()
            : ShiftWeek::parseStartOrFail($weekStart);
        $week = ShiftWeek::where('week_start_date', $monday->toDateString())->first();
        $shifts = $week?->shifts()->orderBy('start_at')->orderBy('id')->get() ?? collect();
        $submitted = $week?->submissions()->pluck('user_id')->all() ?? [];
        $availabilities = $week?->availabilities()->orderBy('start_at')->get()->groupBy('user_id') ?? collect();

        return Inertia::render('shift-board/show', [
            'week' => [
                'start' => $monday->toDateString(),
                'label' => ShiftWeek::label($monday),
                'previous' => $monday->subWeek()->toDateString(),
                'next' => $monday->addWeek()->toDateString(),
                'is_published' => $week?->status === ShiftWeekStatus::Published,
                'is_accepting' => $week?->isAcceptingSubmissions() ?? false,
                'is_past' => $monday->addWeek() <= now(),
            ],
            'version' => $week?->shiftsVersion() ?? ShiftWeek::emptyVersion(),
            'staff' => User::where('is_active', true)->orWhereIn('id', $shifts->pluck('user_id'))->orderBy('staff_code')->get()
                ->map(fn (User $user): array => [
                    ...$user->only(['id', 'name', 'role', 'is_active']),
                    // 希望を出すのはスタッフだけなので、ほかのロールは null にする
                    'has_submitted' => $user->role === Role::Staff ? in_array($user->id, $submitted, true) : null,
                    'availabilities' => ($availabilities->get($user->id) ?? collect())
                        ->map(fn (ShiftAvailability $slot): array => $this->times($slot))->values(),
                ]),
            'shifts' => $shifts->map(fn (Shift $shift): array => [
                'id' => $shift->id, 'user_id' => $shift->user_id, ...$this->times($shift),
            ])->values(),
            'analysis' => $this->board->analyze($monday, $week, $shifts->map(fn (Shift $shift): array => [
                'user_id' => $shift->user_id, 'start_at' => $shift->start_at, 'end_at' => $shift->end_at,
            ])->values()->all()),
        ]);
    }

    /** 保存する前の入力内容で、人員不足と希望の外への配置を計算する。 */
    public function preview(SaveShiftsRequest $request): JsonResponse
    {
        $monday = $request->monday();
        $week = ShiftWeek::where('week_start_date', $monday->toDateString())->first();

        return response()->json($this->board->analyze($monday, $week, $request->items()));
    }

    public function update(SaveShiftsRequest $request, SaveShifts $action): RedirectResponse
    {
        $publish = $request->boolean('publish');
        $week = $action->save($request->monday(), $request->items(), $request->string('version')->toString(), $publish);

        return to_route('shift-board.show', $week->week_start_date->toDateString())->with('message', match (true) {
            $publish => 'シフトを公開しました。シフトに入っている人へメールで知らせます。',
            $week->status === ShiftWeekStatus::Published => '変更を保存しました。影響のある人へメールで知らせます。',
            default => '下書きを保存しました。',
        });
    }

    /** @return array{date: string, start: string, end: string} */
    private function times(Shift|ShiftAvailability $slot): array
    {
        return [
            'date' => $slot->start_at->toDateString(),
            'start' => $slot->start_at->format('H:i'),
            'end' => $slot->end_at->format('H:i'),
        ];
    }
}
