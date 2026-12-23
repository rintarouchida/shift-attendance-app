<?php

use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonImmutable;

function attendance(User $user, string $in, ?string $out): Attendance
{
    return Attendance::create(['user_id' => $user->id, 'work_date' => substr($in, 0, 10), 'clock_in_at' => $in, 'clock_out_at' => $out]);
}

test('自分の勤怠だけを、出勤した日の月にまとめて表示する', function (string $role) {
    $this->travelTo(CarbonImmutable::parse('2026-12-23 12:00'));
    $me = User::factory()->create(['role' => $role]);
    attendance($me, '2026-12-31 18:00', '2027-01-01 01:00');
    attendance($me, '2026-12-22 10:00', null);
    attendance($me, '2026-11-30 10:00', '2026-11-30 15:00');
    attendance(User::factory()->create(), '2026-12-21 10:00', '2026-12-21 15:00');

    $response = $this->actingAs($me)->get(route('attendances.index'))->assertOk();

    expect($response->inertiaProps('attendances'))->toHaveCount(2)
        ->and($response->inertiaProps('attendances.0'))->toMatchArray(['work_date' => '2026-12-22', 'clock_out' => null, 'worked' => null])
        ->and($response->inertiaProps('attendances.1'))->toMatchArray([
            'work_date' => '2026-12-31', 'clock_in' => '18:00', 'clock_out' => '01:00', 'is_next_day' => true,
            'break' => 45, 'worked' => 375, 'night' => 180,
        ])
        ->and($response->inertiaProps('total'))->toBe(['worked' => 375, 'night' => 180])
        ->and($response->inertiaProps('month.next'))->toBe('2027-01');

    $this->get(route('attendances.index', '2027-01'))->assertInertia(fn ($page) => $page->has('attendances', 0));
})->with(['owner', 'manager', 'staff']);

test('正しくない月は 404 になる', function (string $month) {
    $this->actingAs(User::factory()->create())->get(route('attendances.index', $month))->assertNotFound();
})->with(['2026-13', '2026-1', 'abc']);
