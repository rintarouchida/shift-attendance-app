<?php

use App\Enums\CorrectionStatus;
use App\Enums\Role;
use App\Enums\ShiftWeekStatus;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Shift;
use App\Models\ShiftWeek;
use App\Models\StaffingRequirement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;

// デモは毎晩リセットされるため、どの曜日に実行しても同じ状態になることを確かめる
test('どの曜日でもデモデータが揃う', function (string $now) {
    $this->travelTo(CarbonImmutable::parse($now));
    $this->seed(DatabaseSeeder::class);

    expect(User::where('role', Role::Owner)->count())->toBe(1)
        ->and(User::where('role', Role::Manager)->count())->toBe(1)
        ->and(User::where('role', Role::Staff)->count())->toBe(10)
        ->and(ShiftWeek::where('status', ShiftWeekStatus::Published)->count())->toBe(2)
        ->and(ShiftWeek::where('status', ShiftWeekStatus::Draft)->sole()->submission_deadline_at->isFuture())->toBeTrue()
        ->and(Attendance::count())->toBeGreaterThan(0)
        ->and(Attendance::where('clock_out_at', '>', now()->addMinutes(5))->count())->toBe(0)
        ->and(AttendanceCorrection::where('status', CorrectionStatus::Pending)->count())->toBe(2);
})->with(['月曜 0時' => '2026-12-21 00:00', '水曜 3時' => '2026-12-23 03:00', '日曜 23時' => '2026-12-27 23:30']);

test('今週のシフトに人員不足の時間帯がある', function () {
    $this->seed(DatabaseSeeder::class);
    $monday = CarbonImmutable::now()->startOfWeek(CarbonImmutable::MONDAY);
    $shifts = Shift::whereRelation('shiftWeek', 'week_start_date', $monday->toDateString())->get();

    $shortage = 0;
    foreach (range(0, 6) as $offset) {
        $date = $monday->addDays($offset);
        foreach (StaffingRequirement::where('day_of_week', $date->dayOfWeek)->get() as $need) {
            $from = $date->setTime($need->hour, 0);
            $placed = $shifts->filter(fn (Shift $s) => $s->start_at <= $from && $s->end_at >= $from->addHour())->count();
            $shortage += max(0, $need->required_count - $placed);
        }
    }

    expect($shortage)->toBeGreaterThan(0);
});

test('デモアカウントでログインできる', function (string $email) {
    $this->seed(DatabaseSeeder::class);

    $this->post(route('login.store'), ['email' => $email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
})->with(['owner@example.com', 'manager@example.com', 'staff@example.com']);
