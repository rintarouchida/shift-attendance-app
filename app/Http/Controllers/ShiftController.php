<?php

namespace App\Http\Controllers;

use App\Enums\ShiftWeekStatus;
use App\Models\Shift;
use App\Models\ShiftWeek;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** 確定シフトの閲覧。 */
class ShiftController extends Controller
{
    public function index(Request $request, ?string $weekStart = null): Response
    {
        Gate::authorize('viewAny', Shift::class);

        $monday = $weekStart === null
            ? CarbonImmutable::today()->startOfWeek(CarbonImmutable::MONDAY)
            : ShiftWeek::parseStartOrFail($weekStart);
        // 下書きの内容は返さない
        $week = ShiftWeek::where('week_start_date', $monday->toDateString())
            ->where('status', ShiftWeekStatus::Published)->first();
        $shifts = $week?->shifts()->with('user')->orderBy('start_at')->orderBy('end_at')->get()
            ->groupBy(fn (Shift $shift): string => $shift->start_at->toDateString()) ?? collect();

        return Inertia::render('shifts/index', [
            'week' => [
                'label' => ShiftWeek::label($monday),
                'previous' => $monday->subWeek()->toDateString(),
                'next' => $monday->addWeek()->toDateString(),
                'is_published' => $week !== null,
            ],
            'days' => array_map(fn (int $offset): array => [
                'date' => $monday->addDays($offset)->toDateString(),
                'is_today' => $monday->addDays($offset)->isToday(),
                'shifts' => ($shifts->get($monday->addDays($offset)->toDateString()) ?? collect())
                    ->map(fn (Shift $shift): array => [
                        'id' => $shift->id,
                        'name' => $shift->user->name,
                        'start' => $shift->start_at->format('H:i'),
                        'end' => $shift->end_at->format('H:i'),
                        'is_mine' => $shift->user_id === $request->user()->id,
                    ])->values(),
            ], range(0, 6)),
        ]);
    }
}
