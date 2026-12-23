<?php

namespace App\Http\Controllers;

use App\Http\Requests\Shifts\SubmitAvailabilityRequest;
use App\Models\ShiftAvailability;
use App\Models\ShiftWeek;
use App\Services\SubmitAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** スタッフ本人のシフト希望。ほかのスタッフの希望は返さない。 */
class AvailabilityController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('submitAny', ShiftWeek::class);

        return Inertia::render('availabilities/index', [
            'weeks' => ShiftWeek::whereNotNull('submission_deadline_at')
                ->where('week_start_date', '>=', CarbonImmutable::today()->startOfWeek(CarbonImmutable::MONDAY))
                ->orderBy('week_start_date')->get()
                ->map(fn (ShiftWeek $week): array => $this->summary($week, $request)),
        ]);
    }

    public function edit(Request $request, ShiftWeek $shiftWeek): Response
    {
        Gate::authorize('submit', $shiftWeek);

        return Inertia::render('availabilities/edit', [
            'week' => $this->summary($shiftWeek, $request),
            'days' => array_map(
                fn (int $offset): string => $shiftWeek->week_start_date->addDays($offset)->toDateString(),
                range(0, 6),
            ),
            'slots' => $shiftWeek->availabilities()->whereBelongsTo($request->user())->orderBy('start_at')->get()
                ->map(fn (ShiftAvailability $slot): array => [
                    'date' => $slot->start_at->toDateString(),
                    'start' => $slot->start_at->format('H:i'),
                    'end' => $slot->end_at->format('H:i'),
                ]),
        ]);
    }

    public function update(SubmitAvailabilityRequest $request, ShiftWeek $shiftWeek, SubmitAvailability $action): RedirectResponse
    {
        $action->submit($shiftWeek, $request->user(), $request->slots());

        return to_route('availabilities.index')->with('message', ShiftWeek::label($shiftWeek->week_start_date).'の希望を提出しました。');
    }

    /** @return array{id: int, label: string, deadline: string|null, is_open: bool, submitted_at: string|null} */
    private function summary(ShiftWeek $week, Request $request): array
    {
        $submission = $week->submissions()->whereBelongsTo($request->user())->first();

        return [
            'id' => $week->id,
            'label' => ShiftWeek::label($week->week_start_date),
            'deadline' => $week->submission_deadline_at?->isoFormat('M月D日(ddd) HH:mm'),
            'is_open' => $week->isAcceptingSubmissions(),
            'submitted_at' => $submission?->submitted_at->isoFormat('M月D日(ddd) HH:mm'),
        ];
    }
}
