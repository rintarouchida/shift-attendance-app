<?php

use App\Models\StaffingRequirement;
use App\Models\User;

function requirementCounts(int $value = 0): array
{
    return array_fill(0, 7, array_fill(0, 24, $value));
}

test('オーナーと店長は必要人数を設定・上書きでき、スタッフはできない', function (string $role, bool $allowed) {
    StaffingRequirement::create(['day_of_week' => 1, 'hour' => 10, 'required_count' => 5]);
    $counts = requirementCounts();
    $counts[1][10] = 2;
    $counts[0][23] = 3;
    $this->actingAs(User::factory()->create(['role' => $role]));

    $get = $this->get(route('staffing-requirements.edit'));
    $put = $this->put(route('staffing-requirements.update'), ['counts' => $counts]);

    if (! $allowed) {
        $get->assertForbidden();
        $put->assertForbidden();
        expect(StaffingRequirement::sole()->required_count)->toBe(5);

        return;
    }

    $get->assertInertia(fn ($page) => $page->where('counts.1.10', 5)->where('counts.0.0', 0));
    $put->assertRedirect(route('staffing-requirements.edit'));
    expect(StaffingRequirement::count())->toBe(168)
        ->and(StaffingRequirement::where('day_of_week', 1)->where('hour', 10)->sole()->required_count)->toBe(2)
        ->and(StaffingRequirement::sum('required_count'))->toEqual(5);
})->with([['owner', true], ['manager', true], ['staff', false]]);

test('不正な必要人数は受け付けない', function (Closure $counts) {
    $this->actingAs(User::factory()->owner()->create())
        ->put(route('staffing-requirements.update'), ['counts' => $counts()])->assertSessionHasErrors();
    expect(StaffingRequirement::count())->toBe(0);
})->with([
    '負の数' => [fn () => requirementCounts(-1)],
    '100以上' => [fn () => requirementCounts(100)],
    '曜日が足りない' => [fn () => array_slice(requirementCounts(), 1)],
    '時間が足りない' => [fn () => array_fill(0, 7, array_fill(0, 23, 1))],
]);
