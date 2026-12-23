<?php

use App\Enums\ShiftWeekStatus;
use App\Models\AuditLog;
use App\Models\Shift;
use App\Models\ShiftWeek;
use App\Models\StaffingRequirement;
use App\Models\User;
use App\Notifications\ShiftChanged;
use App\Notifications\ShiftPublished;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-12-23 12:00'));
    $this->manager = User::factory()->manager()->create();
    [$this->alice, $this->bob] = User::factory()->count(2)->create();
    $this->actingAs($this->manager);
});

function shiftItem(User $user, string $date, string $start, string $end, ?int $id = null): array
{
    return ['id' => $id, 'user_id' => $user->id, 'date' => $date, 'start' => $start, 'end' => $end];
}

function currentVersion(): string
{
    return ShiftWeek::where('week_start_date', '2026-12-28')->first()?->shiftsVersion() ?? ShiftWeek::emptyVersion();
}

function saveBoard(array $shifts, bool $publish = false, ?string $version = null)
{
    return test()->put(route('shift-board.update', '2026-12-28'), [
        'version' => $version ?? currentVersion(), 'shifts' => $shifts, 'publish' => $publish,
    ]);
}

test('オーナーと店長だけがボードを使える', function () {
    $body = ['version' => currentVersion(), 'shifts' => []];

    foreach ([$this->manager, User::factory()->owner()->create()] as $admin) {
        $this->actingAs($admin)->get(route('shift-board.show'))->assertOk()
            ->assertInertia(fn ($page) => $page->where('week.start', '2026-12-28')->where('version', currentVersion()));
    }

    $this->actingAs($this->alice);
    $this->get(route('shift-board.show'))->assertForbidden();
    $this->put(route('shift-board.update', '2026-12-28'), $body)->assertForbidden();
    $this->postJson(route('shift-board.preview', '2026-12-28'), $body)->assertForbidden();
});

test('下書きを保存しても通知せず、スタッフには見えない', function () {
    saveBoard([shiftItem($this->alice, '2026-12-28', '18:00', '01:00')])->assertRedirect(route('shift-board.show', '2026-12-28'));

    expect(Shift::sole()->end_at->toDateTimeString())->toBe('2026-12-29 01:00:00')
        ->and(ShiftWeek::sole()->status)->toBe(ShiftWeekStatus::Draft);
    Notification::assertNothingSent();

    $this->actingAs($this->alice)->get(route('shifts.index', '2026-12-28'))
        ->assertInertia(fn ($page) => $page->where('week.is_published', false)->has('days.0.shifts', 0));
});

test('公開すると、シフトに入っている人にだけ1通ずつ通知する', function () {
    saveBoard([
        shiftItem($this->alice, '2026-12-28', '10:00', '15:00'),
        shiftItem($this->alice, '2026-12-29', '10:00', '15:00'),
        shiftItem($this->manager, '2026-12-28', '10:00', '15:00'),
    ], publish: true)->assertSessionHasNoErrors();

    expect(ShiftWeek::sole()->status)->toBe(ShiftWeekStatus::Published)
        ->and(ShiftWeek::sole()->published_at)->not->toBeNull();
    Notification::assertSentToTimes($this->alice, ShiftPublished::class, 1);
    Notification::assertSentTo($this->manager, ShiftPublished::class);
    Notification::assertNotSentTo($this->bob, ShiftPublished::class);
});

test('公開後の変更は、影響を受けた人にだけ変更通知を送る', function () {
    $carol = User::factory()->create();
    saveBoard([
        shiftItem($this->alice, '2026-12-28', '10:00', '15:00'),
        shiftItem($this->bob, '2026-12-28', '10:00', '15:00'),
        shiftItem($this->manager, '2026-12-28', '10:00', '15:00'),
    ], publish: true);
    [$a, $b, $m] = Shift::orderBy('id')->pluck('id');

    // alice は時刻の変更、bob は削除、carol は追加、店長はそのまま
    saveBoard([
        shiftItem($this->alice, '2026-12-28', '11:00', '15:00', $a),
        shiftItem($this->manager, '2026-12-28', '10:00', '15:00', $m),
        shiftItem($carol, '2026-12-28', '10:00', '15:00'),
    ])->assertSessionHasNoErrors();

    Notification::assertSentTo([$this->alice, $this->bob, $carol], ShiftChanged::class);
    Notification::assertNotSentTo($this->manager, ShiftChanged::class);
    Notification::assertNotSentTo($carol, ShiftPublished::class);
    expect(ShiftWeek::sole()->status)->toBe(ShiftWeekStatus::Published);
});

test('通知メールに、本人のシフトだけを載せる', function () {
    saveBoard([
        shiftItem($this->alice, '2026-12-28', '18:00', '01:00'),
        shiftItem($this->bob, '2026-12-29', '10:00', '15:00'),
    ], publish: true);
    $week = ShiftWeek::sole();

    expect((string) (new ShiftPublished($week))->toMail($this->alice)->render())
        ->toContain('12月28日(月) 18:00〜翌01:00')->not->toContain('12月29日')
        ->and((string) (new ShiftChanged($week))->toMail(User::factory()->create())->render())
        ->toContain('シフトが変更されました')->toContain('あなたのシフトはありません');
});

test('変えたシフトだけが監査ログに残る', function () {
    saveBoard([shiftItem($this->alice, '2026-12-28', '10:00', '15:00'), shiftItem($this->bob, '2026-12-28', '10:00', '15:00')]);
    [$a, $b] = Shift::orderBy('id')->pluck('id');
    AuditLog::query()->delete();

    saveBoard([shiftItem($this->alice, '2026-12-28', '10:00', '16:00', $a), shiftItem($this->bob, '2026-12-28', '10:00', '15:00', $b)]);

    $log = AuditLog::sole();
    expect($log->auditable_id)->toBe($a)
        ->and($log->before)->toBe(['end_at' => '2026-12-28 15:00:00'])
        ->and($log->after)->toBe(['end_at' => '2026-12-28 16:00:00'])
        ->and($log->actor_id)->toBe($this->manager->id);
});

test('ほかの人が先に更新していたら、上書きせずに知らせる', function () {
    $opened = currentVersion();
    saveBoard([shiftItem($this->alice, '2026-12-28', '10:00', '15:00')]);

    saveBoard([shiftItem($this->bob, '2026-12-28', '10:00', '15:00')], version: $opened)->assertSessionHasErrors('shifts');
    expect(Shift::sole()->user_id)->toBe($this->alice->id);
});

test('画面を開いたあとに公開されていたら、下書きのつもりの保存を止める', function () {
    saveBoard([shiftItem($this->alice, '2026-12-28', '10:00', '15:00')]);
    $opened = currentVersion();
    $id = Shift::sole()->id;
    saveBoard([shiftItem($this->alice, '2026-12-28', '10:00', '15:00', $id)], publish: true);

    saveBoard([], version: $opened)->assertSessionHasErrors('shifts');
    expect(Shift::count())->toBe(1);
});

test('シフトが1件もない週は公開できない', function () {
    saveBoard([], publish: true)->assertSessionHasErrors('shifts');
    expect(ShiftWeek::sole()->status)->toBe(ShiftWeekStatus::Draft);
});

test('不正なシフトは保存しない', function (Closure $shifts, string $field) {
    saveBoard($shifts->call($this))->assertSessionHasErrors($field);
    expect(Shift::count())->toBe(0);
    Notification::assertNothingSent();
})->with([
    '週の外' => [fn () => [shiftItem($this->alice, '2027-01-04', '10:00', '15:00')], 'shifts.0.date'],
    '同じ時刻' => [fn () => [shiftItem($this->alice, '2026-12-28', '10:00', '10:00')], 'shifts.0.end'],
    '同じ人の重なり' => [fn () => [shiftItem($this->alice, '2026-12-28', '20:00', '03:00'), shiftItem($this->alice, '2026-12-29', '02:00', '05:00')], 'shifts'],
    '無効化された人' => [fn () => [shiftItem(User::factory()->inactive()->create(), '2026-12-28', '10:00', '15:00')], 'shifts'],
    '存在しない人' => [fn () => [['id' => null, 'user_id' => 999999, 'date' => '2026-12-28', 'start' => '10:00', 'end' => '15:00']], 'shifts'],
    '存在しないシフト' => [fn () => [shiftItem($this->alice, '2026-12-28', '10:00', '15:00', 999999)], 'shifts'],
]);

test('前の週の日曜から続くシフトとの重なりも見つける', function () {
    ShiftWeek::create(['week_start_date' => '2026-12-21'])->shifts()
        ->create(['user_id' => $this->alice->id, 'start_at' => '2026-12-27 20:00', 'end_at' => '2026-12-28 02:00']);

    saveBoard([shiftItem($this->alice, '2026-12-28', '01:00', '05:00')])->assertSessionHasErrors('shifts');
    saveBoard([shiftItem($this->alice, '2026-12-28', '02:00', '05:00')])->assertSessionHasNoErrors();
});

test('ほかの週のシフトは書き換えられない', function () {
    $other = ShiftWeek::create(['week_start_date' => '2027-01-04'])->shifts()
        ->create(['user_id' => $this->alice->id, 'start_at' => '2027-01-04 10:00', 'end_at' => '2027-01-04 15:00']);

    saveBoard([shiftItem($this->alice, '2026-12-28', '10:00', '15:00', $other->id)])->assertSessionHasErrors('shifts');
    expect($other->refresh()->start_at->toDateString())->toBe('2027-01-04');
});

test('終わった週は変更できない', function () {
    $this->put(route('shift-board.update', '2026-12-14'), [
        'version' => ShiftWeek::emptyVersion(), 'shifts' => [shiftItem($this->alice, '2026-12-14', '10:00', '15:00')],
    ])->assertSessionHasErrors('shifts');
    expect(Shift::count())->toBe(0);
});

test('保存前に、人員不足と希望の外への配置を計算して返す', function () {
    StaffingRequirement::create(['day_of_week' => 1, 'hour' => 10, 'required_count' => 3]);
    $week = ShiftWeek::create(['week_start_date' => '2026-12-28', 'submission_deadline_at' => '2026-12-23 23:59']);
    $week->submissions()->create(['user_id' => $this->alice->id, 'submitted_at' => now()]);
    $week->availabilities()->create(['user_id' => $this->alice->id, 'start_at' => '2026-12-28 10:00', 'end_at' => '2026-12-28 14:00']);

    // 未提出の bob と、希望を出さない店長は「希望の外」にしない
    $this->postJson(route('shift-board.preview', '2026-12-28'), ['version' => 'x', 'shifts' => [
        shiftItem($this->bob, '2026-12-28', '10:00', '15:00'),
        shiftItem($this->alice, '2026-12-28', '10:00', '15:00'),
        shiftItem($this->manager, '2026-12-29', '10:00', '15:00'),
    ]])->assertOk()
        ->assertJsonPath('staffing.shortage_hours', 1)
        ->assertJsonPath('staffing.days.0.hours.10', ['required' => 3, 'placed' => 2])
        ->assertJsonPath('outside', [1]);
    expect(Shift::count())->toBe(0);
});

test('ボードに希望と提出状況を表示し、時給は含めない', function () {
    $this->alice->hourlyWages()->create(['amount' => 1234, 'effective_from' => '2026-01-01']);
    $week = ShiftWeek::create(['week_start_date' => '2026-12-28', 'submission_deadline_at' => '2026-12-23 23:59']);
    $week->submissions()->create(['user_id' => $this->alice->id, 'submitted_at' => now()]);
    $week->availabilities()->create(['user_id' => $this->alice->id, 'start_at' => '2026-12-28 18:00', 'end_at' => '2026-12-29 01:00']);

    $response = $this->get(route('shift-board.show', '2026-12-28'));
    $staff = collect($response->inertiaProps('staff'))->keyBy('id');

    expect($staff[$this->alice->id]['availabilities'])->toBe([['date' => '2026-12-28', 'start' => '18:00', 'end' => '01:00']])
        ->and($staff[$this->alice->id]['has_submitted'])->toBeTrue()
        ->and($staff[$this->bob->id]['has_submitted'])->toBeFalse()
        ->and($staff[$this->manager->id]['has_submitted'])->toBeNull()
        ->and($staff->toJson())->not->toContain('1234')->not->toContain('email');
});
