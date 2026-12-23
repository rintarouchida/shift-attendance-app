<?php

use App\Enums\ShiftWeekStatus;
use App\Models\ShiftWeek;
use App\Models\User;
use App\Notifications\AvailabilityReminder;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00')));

test('オーナーと店長は締め切りを設定・変更でき、スタッフはできない', function (string $role, bool $allowed) {
    $this->actingAs(User::factory()->create(['role' => $role]));
    $url = route('shift-weeks.deadline.update', '2026-12-28');

    if (! $allowed) {
        $this->get(route('shift-weeks.index'))->assertForbidden();
        $this->put($url, ['deadline' => '2026-12-23T23:59'])->assertForbidden();
        expect(ShiftWeek::count())->toBe(0);

        return;
    }

    $this->put($url, ['deadline' => '2026-12-23T23:59'])->assertRedirect(route('shift-weeks.index'));
    $this->put($url, ['deadline' => '2026-12-24T18:00'])->assertSessionHasNoErrors();
    expect(ShiftWeek::sole()->submission_deadline_at->toDateTimeString())->toBe('2026-12-24 18:00:00');
})->with([['owner', true], ['manager', true], ['staff', false]]);

test('過去の日時と、週が始まったあとの日時は設定できない', function (string $deadline, bool $valid) {
    $response = $this->actingAs(User::factory()->owner()->create())
        ->put(route('shift-weeks.deadline.update', '2026-12-28'), ['deadline' => $deadline]);

    $valid ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('deadline');
})->with([['2026-12-22T09:59', false], ['2026-12-27T23:59', true], ['2026-12-28T00:00', false], ['invalid', false]]);

test('月曜日以外の日付は対象の週として扱わない', function (string $date) {
    $this->actingAs(User::factory()->owner()->create())
        ->put(route('shift-weeks.deadline.update', $date), ['deadline' => '2026-12-23T23:59'])->assertNotFound();
})->with(['2026-12-29', '2026-02-30', 'abc']);

test('公開済みの週の締め切りは変更できない', function () {
    ShiftWeek::create(['week_start_date' => '2026-12-28', 'status' => ShiftWeekStatus::Published]);

    $this->actingAs(User::factory()->owner()->create())
        ->put(route('shift-weeks.deadline.update', '2026-12-28'), ['deadline' => '2026-12-23T23:59'])
        ->assertSessionHasErrors('deadline');
});

test('来週から6週分と、在籍中のスタッフの提出状況を表示する', function () {
    [$submitted, $waiting] = User::factory()->count(2)->create();
    User::factory()->inactive()->create();
    $week = ShiftWeek::create(['week_start_date' => '2026-12-28', 'submission_deadline_at' => '2026-12-23 23:59']);
    $week->submissions()->create(['user_id' => $submitted->id, 'submitted_at' => now()]);

    $this->actingAs(User::factory()->manager()->create())->get(route('shift-weeks.index'))
        ->assertInertia(fn ($page) => $page
            ->has('weeks', 6)->where('staffCount', 2)
            ->where('weeks.0.week_start', '2026-12-28')
            ->where('weeks.0.unsubmitted', [$waiting->name])
            ->where('weeks.0.is_open', true)
            ->where('weeks.1.deadline', null)
            ->where('weeks.1.suggested_deadline', '2026-12-30T23:59'));
});

test('締め切りの前日に、在籍中の未提出スタッフにだけリマインドを送る', function () {
    Notification::fake();
    [$submitted, $waiting] = User::factory()->count(2)->create();
    $others = [User::factory()->inactive()->create(), User::factory()->owner()->create(), User::factory()->manager()->create(), $submitted];
    $week = ShiftWeek::create(['week_start_date' => '2026-12-28', 'submission_deadline_at' => '2026-12-23 23:59']);
    $week->submissions()->create(['user_id' => $submitted->id, 'submitted_at' => now()]);

    $this->artisan('shifts:remind')->assertSuccessful();

    Notification::assertSentTo($waiting, AvailabilityReminder::class);
    Notification::assertNotSentTo($others, AvailabilityReminder::class);
    Notification::assertCount(1);
});

test('締め切りが翌日ではない週と、公開済みの週は対象にしない', function (string $deadline, ShiftWeekStatus $status, int $count) {
    Notification::fake();
    User::factory()->create();
    ShiftWeek::create(['week_start_date' => '2026-12-28', 'submission_deadline_at' => $deadline, 'status' => $status]);

    $this->artisan('shifts:remind');

    Notification::assertCount($count);
})->with([
    '当日' => ['2026-12-22 23:59', ShiftWeekStatus::Draft, 0],
    '翌日の最初' => ['2026-12-23 00:00', ShiftWeekStatus::Draft, 1],
    '翌日の最後' => ['2026-12-23 23:59', ShiftWeekStatus::Draft, 1],
    '翌々日' => ['2026-12-24 00:00', ShiftWeekStatus::Draft, 0],
    '公開済み' => ['2026-12-23 23:59', ShiftWeekStatus::Published, 0],
]);

test('キューで待っている間に提出された場合は送らない', function () {
    $staff = User::factory()->create();
    $week = ShiftWeek::create(['week_start_date' => '2026-12-28', 'submission_deadline_at' => '2026-12-23 23:59'])->refresh();
    $reminder = new AvailabilityReminder($week);
    expect($reminder->shouldSend($staff, 'mail'))->toBeTrue()
        ->and((string) $reminder->toMail($staff)->render())->toContain('12月23日(水) 23:59');

    $week->submissions()->create(['user_id' => $staff->id, 'submitted_at' => now()]);
    expect($reminder->shouldSend($staff, 'mail'))->toBeFalse();
});

test('リマインドは毎日10時に実行される', function () {
    $event = collect(app(Schedule::class)->events())->sole(fn ($e) => str_contains($e->command, 'shifts:remind'));

    expect($event->expression)->toBe('0 10 * * *')->and($event->timezone)->toBe('Asia/Tokyo');
});
