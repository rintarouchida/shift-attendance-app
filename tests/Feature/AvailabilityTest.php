<?php

use App\Enums\ShiftWeekStatus;
use App\Models\ShiftAvailability;
use App\Models\ShiftSubmission;
use App\Models\ShiftWeek;
use App\Models\User;
use Carbon\CarbonImmutable;

beforeEach(function () {
    // 2026-12-23 は水曜。対象は翌週（12/28 月曜〜1/3 日曜）で、締め切りは今日の 23:59
    $this->travelTo(CarbonImmutable::parse('2026-12-23 12:00'));
    $this->week = ShiftWeek::create(['week_start_date' => '2026-12-28', 'submission_deadline_at' => '2026-12-23 23:59']);
    $this->staff = User::factory()->create();
});

function slot(string $date, string $start, string $end): array
{
    return compact('date', 'start', 'end');
}

test('1日に複数の時間帯と、日をまたぐ時間帯を提出できる', function () {
    $this->actingAs($this->staff)->put(route('availabilities.update', $this->week), ['slots' => [
        slot('2026-12-28', '17:00', '22:00'),
        slot('2026-12-28', '10:00', '14:00'),
        slot('2027-01-03', '18:00', '01:00'),
        slot('2026-12-30', '18:00', '00:00'),
    ]])->assertRedirect(route('availabilities.index'));

    expect(ShiftAvailability::orderBy('start_at')->get()->map(fn ($s) => $s->start_at->format('m/d H:i').'-'.$s->end_at->format('m/d H:i'))->all())
        ->toBe(['12/28 10:00-12/28 14:00', '12/28 17:00-12/28 22:00', '12/30 18:00-12/31 00:00', '01/03 18:00-01/04 01:00'])
        ->and(ShiftSubmission::sole()->user_id)->toBe($this->staff->id);

    $this->get(route('availabilities.edit', $this->week))->assertInertia(fn ($page) => $page
        ->component('availabilities/edit')->has('days', 7)
        ->where('slots.3', slot('2027-01-03', '18:00', '01:00')));
});

test('締め切りまでは何度でも修正でき、前の内容は置き換わる', function () {
    $this->actingAs($this->staff);
    $this->put(route('availabilities.update', $this->week), ['slots' => [slot('2026-12-28', '10:00', '14:00'), slot('2026-12-29', '10:00', '14:00')]]);
    $this->put(route('availabilities.update', $this->week), ['slots' => [slot('2026-12-30', '11:00', '15:00')]]);

    expect(ShiftAvailability::sole()->start_at->toDateTimeString())->toBe('2026-12-30 11:00:00')
        ->and(ShiftSubmission::count())->toBe(1);
});

test('締め切りの時刻を過ぎるとロックされる', function (string $now, bool $accepted) {
    $this->travelTo(CarbonImmutable::parse($now));
    $response = $this->actingAs($this->staff)
        ->put(route('availabilities.update', $this->week), ['slots' => [slot('2026-12-28', '10:00', '14:00')]]);

    $accepted ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('slots');
    expect(ShiftAvailability::count())->toBe($accepted ? 1 : 0)
        ->and(ShiftSubmission::count())->toBe($accepted ? 1 : 0);
    // 締め切り後も、自分の希望は確認できる
    $this->get(route('availabilities.edit', $this->week))->assertOk()
        ->assertInertia(fn ($page) => $page->where('week.is_open', $accepted));
})->with([['2026-12-23 23:59:59', true], ['2026-12-24 00:00:00', false]]);

test('公開済みの週には提出できない', function () {
    $this->week->update(['status' => ShiftWeekStatus::Published]);

    $this->actingAs($this->staff)
        ->put(route('availabilities.update', $this->week), ['slots' => [slot('2026-12-28', '10:00', '14:00')]])
        ->assertSessionHasErrors('slots');
});

test('締め切りが未設定の週は、一覧に出ず提出もできない', function () {
    $this->week->update(['submission_deadline_at' => null]);
    $this->actingAs($this->staff);

    $this->get(route('availabilities.index'))->assertInertia(fn ($page) => $page->has('weeks', 0));
    $this->get(route('availabilities.edit', $this->week))->assertForbidden();
    $this->put(route('availabilities.update', $this->week), ['slots' => [], 'unavailable' => true])->assertForbidden();
});

test('出勤できる日がない場合は、明示すれば提出できる', function () {
    $this->actingAs($this->staff);
    $this->put(route('availabilities.update', $this->week), ['slots' => []])->assertSessionHasErrors('slots');
    expect(ShiftSubmission::count())->toBe(0);

    $this->put(route('availabilities.update', $this->week), ['slots' => [], 'unavailable' => true])->assertSessionHasNoErrors();
    expect(ShiftSubmission::count())->toBe(1);
});

test('不正な時間帯は受け付けない', function (array $slots, string $field) {
    $this->actingAs($this->staff)
        ->put(route('availabilities.update', $this->week), ['slots' => $slots])
        ->assertSessionHasErrors($field);
    expect(ShiftAvailability::count())->toBe(0);
})->with([
    '前の週' => [[slot('2026-12-27', '10:00', '14:00')], 'slots.0.date'],
    '次の週' => [[slot('2027-01-04', '10:00', '14:00')], 'slots.0.date'],
    '同じ時刻' => [[slot('2026-12-28', '10:00', '10:00')], 'slots.0.end'],
    '存在しない時刻' => [[slot('2026-12-28', '10:00', '25:00')], 'slots.0.end'],
    '同じ日の重なり' => [[slot('2026-12-28', '13:00', '18:00'), slot('2026-12-28', '10:00', '14:00')], 'slots.0.start'],
    '翌日との重なり' => [[slot('2026-12-28', '20:00', '03:00'), slot('2026-12-29', '02:00', '05:00')], 'slots.1.start'],
    '内側に含まれる重なり' => [[slot('2026-12-28', '10:00', '20:00'), slot('2026-12-28', '11:00', '12:00'), slot('2026-12-28', '15:00', '16:00')], 'slots.2.start'],
]);

test('隣り合う時間帯は重なりとみなさない', function () {
    $this->actingAs($this->staff)
        ->put(route('availabilities.update', $this->week), ['slots' => [slot('2026-12-28', '10:00', '14:00'), slot('2026-12-28', '14:00', '18:00')]])
        ->assertSessionHasNoErrors();
});

test('ほかのスタッフの希望は返さず、上書きもしない', function () {
    $other = User::factory()->create();
    $this->week->availabilities()->create(['user_id' => $other->id, 'start_at' => '2026-12-28 10:00', 'end_at' => '2026-12-28 14:00']);
    $this->week->submissions()->create(['user_id' => $other->id, 'submitted_at' => now()]);

    $this->actingAs($this->staff);
    $this->get(route('availabilities.edit', $this->week))
        ->assertInertia(fn ($page) => $page->has('slots', 0)->where('week.submitted_at', null));
    $this->put(route('availabilities.update', $this->week), ['slots' => [], 'unavailable' => true]);

    expect(ShiftAvailability::sole()->user_id)->toBe($other->id);
});

test('オーナーと店長はシフト希望を提出できない', function (string $role) {
    $this->actingAs(User::factory()->create(['role' => $role]));

    $this->get(route('availabilities.index'))->assertForbidden();
    $this->get(route('availabilities.edit', $this->week))->assertForbidden();
    $this->put(route('availabilities.update', $this->week), ['slots' => [], 'unavailable' => true])->assertForbidden();
})->with(['owner', 'manager']);
