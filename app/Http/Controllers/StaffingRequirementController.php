<?php

namespace App\Http\Controllers;

use App\Http\Requests\Shifts\UpdateStaffingRequirementsRequest;
use App\Models\StaffingRequirement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StaffingRequirementController extends Controller
{
    public function edit(): Response
    {
        Gate::authorize('manage', StaffingRequirement::class);

        $counts = array_fill(0, 7, array_fill(0, 24, 0));
        foreach (StaffingRequirement::all() as $row) {
            $counts[$row->day_of_week][$row->hour] = $row->required_count;
        }

        return Inertia::render('staffing-requirements/edit', ['counts' => $counts]);
    }

    public function update(UpdateStaffingRequirementsRequest $request): RedirectResponse
    {
        $rows = [];
        foreach ($request->validated('counts') as $day => $hours) {
            foreach ($hours as $hour => $count) {
                $rows[] = ['day_of_week' => $day, 'hour' => $hour, 'required_count' => $count];
            }
        }

        StaffingRequirement::upsert($rows, ['day_of_week', 'hour'], ['required_count']);

        return to_route('staffing-requirements.edit')->with('message', '必要な人数を保存しました。');
    }
}
