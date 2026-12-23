<?php

use App\Enums\CorrectionStatus;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\CorrectionRequested;
use App\Notifications\CorrectionReviewed;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-12-23 12:00'));
    $this->owner = User::factory()->owner()->create();
    $this->manager = User::factory()->create(['role' => 'manager']);
    $this->staff = User::factory()->create();
    $this->attendance = Attendance::create([
        'user_id' => $this->staff->id, 'work_date' => '2026-12-21', 'clock_in_at' => '2026-12-21 10:00', 'clock_out_at' => '2026-12-21 15:00',
    ]);
});

function apply(array $input = [])
{
    return test()->post(route('corrections.store'), [
        'attendance_id' => test()->attendance->id, 'date' => '2026-12-21', 'start' => '10:00', 'end' => '15:30', 'reason' => '打刻が早すぎました', ...$input,
    ]);
}

function correction(User $user, ?Attendance $attendance, string $in, ?string $out): AttendanceCorrection
{
    return AttendanceCorrection::create([
        'user_id' => $user->id, 'attendance_id' => $attendance?->id, 'requested_clock_in_at' => $in, 'requested_clock_out_at' => $out,
        'reason' => '理由', 'status' => CorrectionStatus::Pending,
    ]);
}

test('修正を申請すると、管理者へ通知し、承認されるまで勤怠は変わらない', function () {
    $inactive = User::factory()->owner()->inactive()->create();
    $this->actingAs($this->staff);
    apply()->assertSessionHasNoErrors()->assertRedirect(route('corrections.index'));

    $correction = AttendanceCorrection::sole();
    expect($correction->user_id)->toBe($this->staff->id)
        ->and($correction->status)->toBe(CorrectionStatus::Pending)
        ->and($correction->requested_clock_out_at->toDateTimeString())->toBe('2026-12-21 15:30:00')
        ->and($this->attendance->refresh()->clock_out_at->format('H:i'))->toBe('15:00');

    Notification::assertSentTo([$this->owner, $this->manager], CorrectionRequested::class);
    Notification::assertNotSentTo([$this->staff, $inactive], CorrectionRequested::class);
    expect(new CorrectionRequested($correction))->toBeInstanceOf(ShouldQueue::class);

    // 結果が出るまで、同じ打刻は二重に申請できない
    apply(['end' => '16:00'])->assertSessionHasErrors('reason');
});

test('承認すると申請した時刻で勤怠が確定し、元の打刻は監査ログに残る', function () {
    $correction = correction($this->staff, $this->attendance, '2026-12-21 22:00', '2026-12-22 02:00');
    $this->actingAs($this->manager)->post(route('corrections.approve', $correction))->assertSessionHasNoErrors();

    $this->attendance->refresh();
    expect($this->attendance->clock_in_at->toDateTimeString())->toBe('2026-12-21 22:00:00')
        ->and($this->attendance->clock_out_at->toDateTimeString())->toBe('2026-12-22 02:00:00')
        ->and($correction->refresh()->status)->toBe(CorrectionStatus::Approved)
        ->and($correction->reviewed_by)->toBe($this->manager->id);

    $updated = AuditLog::where('auditable_type', $this->attendance->getMorphClass())->where('action', 'updated')->sole();
    expect($updated->actor_id)->toBe($this->manager->id)
        ->and(json_encode($updated->before))->toContain('2026-12-21 10:00');
    $approved = AuditLog::where('action', 'approved')->sole();
    expect($approved->actor_id)->toBe($this->manager->id)->and($approved->after)->not->toHaveKey('self_approved');
    Notification::assertSentTo($this->staff, CorrectionReviewed::class);
});

test('打刻がない日の申請を承認すると、新しい勤怠ができる', function () {
    $this->actingAs($this->staff);
    apply(['attendance_id' => null, 'date' => '2026-12-20', 'start' => '18:00', 'end' => '01:00'])->assertSessionHasNoErrors();
    $correction = AttendanceCorrection::sole();
    $this->actingAs($this->owner)->post(route('corrections.approve', $correction))->assertSessionHasNoErrors();

    $created = Attendance::where('work_date', '2026-12-20')->sole();
    expect($created->user_id)->toBe($this->staff->id)
        ->and($created->clock_out_at->toDateTimeString())->toBe('2026-12-21 01:00:00')
        ->and($correction->refresh()->attendance_id)->toBe($created->id);
});

test('却下すると、勤怠は変わらず、結果を通知する', function () {
    $correction = correction($this->staff, $this->attendance, '2026-12-21 10:00', '2026-12-21 16:00');
    $this->actingAs($this->owner)->post(route('corrections.reject', $correction))->assertSessionHasNoErrors();

    expect($correction->refresh()->status)->toBe(CorrectionStatus::Rejected)
        ->and($this->attendance->refresh()->clock_out_at->format('H:i'))->toBe('15:00')
        ->and(AuditLog::where('action', 'rejected')->count())->toBe(1);
    Notification::assertSentTo($this->staff, CorrectionReviewed::class);

    // 処理済みの申請は、あとから承認できない
    $this->post(route('corrections.approve', $correction))->assertSessionHasErrors('correction');
    expect($this->attendance->refresh()->clock_out_at->format('H:i'))->toBe('15:00');
});

test('自分の申請は承認できず、管理者がオーナー1人だけなら自己承認として記録する', function () {
    $own = correction($this->owner, null, '2026-12-22 10:00', '2026-12-22 15:00');
    $this->actingAs($this->owner)->post(route('corrections.approve', $own))->assertForbidden();

    $this->manager->forceFill(['is_active' => false])->save();
    $this->post(route('corrections.approve', $own))->assertRedirect()->assertSessionHasNoErrors();
    expect(AuditLog::where('action', 'approved')->sole()->after)->toHaveKey('self_approved', true);
});

test('店長は、ほかに管理者がいなくても自己承認できない', function () {
    $this->owner->forceFill(['is_active' => false])->save();
    $own = correction($this->manager, null, '2026-12-22 10:00', '2026-12-22 15:00');

    $this->actingAs($this->manager)->post(route('corrections.approve', $own))->assertForbidden();
});

test('スタッフは、申請の一覧を見ることも処理することもできない', function () {
    $correction = correction($this->staff, $this->attendance, '2026-12-21 10:00', '2026-12-21 16:00');
    $this->actingAs($this->staff);

    $this->get(route('correction-reviews.index'))->assertForbidden();
    $this->post(route('corrections.approve', $correction))->assertForbidden();
    $this->post(route('corrections.reject', $correction))->assertForbidden();
    expect($correction->refresh()->status)->toBe(CorrectionStatus::Pending);
});

test('他人の打刻は、表示も申請もできない', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('corrections.create', ['attendance' => $this->attendance->id]))->assertNotFound();
    apply()->assertSessionHasErrors('attendance_id');
    correction($this->staff, $this->attendance, '2026-12-21 10:00', '2026-12-21 16:00');
    $this->get(route('corrections.index'))->assertInertia(fn ($page) => $page->has('corrections', 0));
});

test('正しくない内容は申請できない', function (array $input, string $field) {
    $this->actingAs($this->staff);
    apply($input)->assertSessionHasErrors($field);
    expect(AttendanceCorrection::count())->toBe(0);
})->with([
    '今と同じ' => [['end' => '15:00'], 'start'],
    '未来の出勤' => [['date' => '2026-12-23', 'start' => '12:01', 'end' => '13:00'], 'start'],
    '未来の退勤' => [['date' => '2026-12-23', 'start' => '10:00', 'end' => '12:01'], 'end'],
    '退勤済みなのに退勤が空' => [['end' => ''], 'end'],
    '終わったはずの日で退勤が空' => [['attendance_id' => null, 'date' => '2026-12-20', 'end' => ''], 'end'],
    '出勤と退勤が同じ' => [['start' => '10:00', 'end' => '10:00'], 'end'],
    '理由なし' => [['reason' => ''], 'reason'],
    'ほかの打刻と重なる' => [['attendance_id' => null, 'start' => '14:59', 'end' => '18:00'], 'start'],
]);

test('ほかの打刻と隣り合う時間は申請できる', function () {
    $this->actingAs($this->staff);
    apply(['attendance_id' => null, 'start' => '15:00', 'end' => '18:00'])->assertSessionHasNoErrors();
});

test('申請のあとに打刻が増えて重なったら、承認できない', function () {
    $correction = correction($this->staff, null, '2026-12-22 10:00', '2026-12-22 15:00');
    Attendance::create(['user_id' => $this->staff->id, 'work_date' => '2026-12-22', 'clock_in_at' => '2026-12-22 14:00', 'clock_out_at' => '2026-12-22 18:00']);

    $this->actingAs($this->owner)->post(route('corrections.approve', $correction))->assertSessionHasErrors('correction');
    expect($correction->refresh()->status)->toBe(CorrectionStatus::Pending)->and(Attendance::count())->toBe(2);
});

test('勤務中に出勤時刻だけを申請し、承認前に退勤しても、退勤の打刻は残る', function () {
    $open = Attendance::create(['user_id' => $this->staff->id, 'work_date' => '2026-12-23', 'clock_in_at' => '2026-12-23 10:10']);
    $this->actingAs($this->staff);
    apply(['attendance_id' => $open->id, 'date' => '2026-12-23', 'end' => ''])->assertSessionHasNoErrors();
    $open->update(['clock_out_at' => '2026-12-23 11:50']);

    $this->actingAs($this->owner)->post(route('corrections.approve', AttendanceCorrection::sole()))->assertSessionHasNoErrors();
    expect($open->refresh()->clock_in_at->format('H:i'))->toBe('10:00')->and($open->clock_out_at->format('H:i'))->toBe('11:50');
});

test('通知メールに、申請の内容と結果を載せる', function () {
    $correction = correction($this->staff, $this->attendance, '2026-12-21 22:00', '2026-12-22 02:00');
    $requested = (new CorrectionRequested($correction))->toMail($this->owner)->render()->toHtml();
    expect($requested)->toContain($this->staff->name)->toContain('22:00〜翌02:00');

    $correction->update(['status' => CorrectionStatus::Rejected]);
    expect((new CorrectionReviewed($correction))->toMail($this->staff)->subject)->toContain('却下されました');
});
