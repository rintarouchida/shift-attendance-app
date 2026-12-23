<?php

use App\Enums\CorrectionStatus;
use App\Enums\ShiftWeekStatus;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\ShiftWeek;
use App\Models\StaffingRequirement;
use App\Models\User;
use Carbon\CarbonImmutable;

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-12-23 12:00')));

test('ログインしていなければ、ログイン画面へ移る', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('管理者には、本日の出勤者、未処理の申請、人員不足を表示する', function (string $role) {
    $staff = User::factory()->create();
    $punch = fn (string $date, string $in, ?string $out) => Attendance::create(['user_id' => $staff->id, 'work_date' => $date, 'clock_in_at' => $in, 'clock_out_at' => $out]);
    $punch('2026-12-22', '2026-12-22 10:00', '2026-12-22 15:00');
    $punch('2026-12-22', '2026-12-22 19:00', null); // 出勤から17時間：退勤忘れ
    $overnight = $punch('2026-12-22', '2026-12-22 23:00', null); // 出勤から13時間：勤務中
    $today = $punch('2026-12-23', '2026-12-23 09:00', '2026-12-23 11:00');

    foreach ([CorrectionStatus::Pending, CorrectionStatus::Rejected] as $status) {
        AttendanceCorrection::create(['user_id' => $staff->id, 'requested_clock_in_at' => now(), 'reason' => 'x', 'status' => $status]);
    }

    // 月曜の10時台と11時台に2人ずつ必要なところへ、1人だけ10〜11時に入れる
    foreach ([10, 11] as $hour) {
        StaffingRequirement::create(['day_of_week' => 1, 'hour' => $hour, 'required_count' => 2]);
    }
    ShiftWeek::create(['week_start_date' => '2026-12-21', 'status' => ShiftWeekStatus::Published])
        ->shifts()->create(['user_id' => $staff->id, 'start_at' => '2026-12-21 10:00', 'end_at' => '2026-12-21 11:00']);

    $response = $this->actingAs(User::factory()->create(['role' => $role]))->get(route('dashboard'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('dashboard')->where('pendingCorrections', 1));

    expect(array_column($response->inertiaProps('attendances'), 'id'))->toBe([$overnight->id, $today->id])
        ->and($response->inertiaProps('weeks.0.shortage_hours'))->toBe(3)
        ->and($response->inertiaProps('weeks.0.days.0.shortage_hours'))->toBe(3)
        ->and($response->inertiaProps('weeks.0.days.1.shortage_hours'))->toBe(0)
        ->and($response->inertiaProps('weeks.1.shortage_hours'))->toBe(4)
        ->and($response->inertiaProps('weeks.1.is_published'))->toBeFalse();
})->with(['owner', 'manager']);

test('スタッフのマイページには、自分の今週のシフトと申請だけを表示する', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $week = ShiftWeek::create(['week_start_date' => '2026-12-21', 'status' => ShiftWeekStatus::Published]);

    foreach ([$me, $other] as $user) {
        $week->shifts()->create(['user_id' => $user->id, 'start_at' => '2026-12-23 18:00', 'end_at' => '2026-12-24 01:00']);
        AttendanceCorrection::create(['user_id' => $user->id, 'requested_clock_in_at' => now(), 'reason' => $user->email, 'status' => CorrectionStatus::Pending]);
    }

    $response = $this->actingAs($me)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('my-page')->has('shifts', 1)->has('corrections', 1)->missing('attendances'));

    expect($response->inertiaProps('shifts.0'))->toMatchArray(['date' => '2026-12-23', 'start' => '18:00', 'end' => '01:00', 'is_today' => true])
        ->and($response->inertiaProps('corrections.0.reason'))->toBe($me->email);
});

test('公開前のシフトは、マイページに出さない', function () {
    $me = User::factory()->create();
    ShiftWeek::create(['week_start_date' => '2026-12-21', 'status' => ShiftWeekStatus::Draft])
        ->shifts()->create(['user_id' => $me->id, 'start_at' => '2026-12-23 10:00', 'end_at' => '2026-12-23 15:00']);

    $this->actingAs($me)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->has('shifts', 0)->where('week.is_published', false));
});
