<?php

use App\Enums\ShiftWeekStatus;
use App\Models\ShiftWeek;
use App\Models\User;
use Carbon\CarbonImmutable;

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-12-23 12:00')));

test('公開済みのシフトは、どのロールでも全員分を見られ、自分の分が分かる', function (string $role) {
    $me = User::factory()->create(['role' => $role]);
    $other = User::factory()->create();
    $week = ShiftWeek::create(['week_start_date' => '2026-12-21', 'status' => ShiftWeekStatus::Published]);
    $week->shifts()->create(['user_id' => $other->id, 'start_at' => '2026-12-23 10:00', 'end_at' => '2026-12-23 15:00']);
    $week->shifts()->create(['user_id' => $me->id, 'start_at' => '2026-12-23 18:00', 'end_at' => '2026-12-24 01:00']);

    $response = $this->actingAs($me)->get(route('shifts.index'))->assertOk();
    $day = $response->inertiaProps('days')[2];

    expect($day['is_today'])->toBeTrue()
        ->and(array_column($day['shifts'], 'is_mine'))->toBe([false, true])
        ->and($day['shifts'][1])->toMatchArray(['name' => $me->name, 'start' => '18:00', 'end' => '01:00'])
        ->and(json_encode($day))->not->toContain($other->email);
})->with(['owner', 'manager', 'staff']);

test('下書きの週は、オーナーにも閲覧画面では内容を返さない', function () {
    $owner = User::factory()->owner()->create();
    ShiftWeek::create(['week_start_date' => '2026-12-28'])->shifts()
        ->create(['user_id' => $owner->id, 'start_at' => '2026-12-28 10:00', 'end_at' => '2026-12-28 15:00']);

    $this->actingAs($owner)->get(route('shifts.index', '2026-12-28'))
        ->assertInertia(fn ($page) => $page->where('week.is_published', false)->has('days.0.shifts', 0));
});

test('月曜日以外の日付は 404 になる', function () {
    $this->actingAs(User::factory()->create())->get(route('shifts.index', '2026-12-29'))->assertNotFound();
});
