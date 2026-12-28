<?php

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\HourlyWage;
use App\Models\User;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 23:59:59'));
    $this->owner = User::factory()->owner()->create();
    $this->staff = User::factory()->create();
    $this->actingAs($this->owner);
    $this->staff->hourlyWages()->create(['amount' => 1200, 'effective_from' => '2026-12-01']);

    $this->travelTo(CarbonImmutable::parse('2026-12-23 00:00:00'));
    $this->actingAs($this->staff);
    $attendance = Attendance::create(['user_id' => $this->staff->id, 'work_date' => '2026-12-23', 'clock_in_at' => '2026-12-23 00:00']);
    $attendance->update(['clock_out_at' => '2026-12-23 05:00']);
    $this->actingAs($this->owner);
});

test('オーナーは、だれが何をどう変えたかを新しい順に見られる', function () {
    $response = $this->get(route('audit-logs.index'))->assertOk();

    expect($response->inertiaProps('logs'))->toHaveCount(3)
        ->and($response->inertiaProps('logs.0'))->toMatchArray([
            'actor' => $this->staff->name, 'action' => '変更', 'target' => '出退勤', 'subject' => $this->staff->name,
            'changes' => [['label' => '退勤', 'before' => null, 'after' => '2026-12-23 05:00:00']],
        ])
        ->and($response->inertiaProps('logs.2.changes'))->toContain(['label' => '時給', 'before' => null, 'after' => '1,200円'])
        ->and($response->inertiaProps('logs.1.changes'))->toContain(['label' => '勤務日', 'before' => null, 'after' => '2026-12-23']);
});

test('条件で絞り込める', function (array $filters, int $expected) {
    if (isset($filters['actor'])) {
        $filters['actor'] = $this->{$filters['actor']}->id;
    }

    $this->get(route('audit-logs.index', $filters))->assertOk()
        ->assertInertia(fn ($page) => $page->has('logs', $expected)->where('page.total', $expected));
})->with([
    '操作者' => [['actor' => 'staff'], 2],
    '操作' => [['action' => 'updated'], 1],
    '対象' => [['target' => 'wage'], 1],
    '終了日はその日を含む' => [['to' => '2026-12-22'], 1],
    '開始日はその日を含む' => [['from' => '2026-12-23'], 2],
    '組み合わせ' => [['actor' => 'staff', 'action' => 'created', 'target' => 'attendance'], 1],
    '空の条件' => [['actor' => null, 'action' => '', 'from' => ''], 3],
    '該当なし' => [['action' => 'rejected'], 0],
]);

test('正しくない条件は弾く', function (array $filters, string $field) {
    $this->get(route('audit-logs.index', $filters))->assertSessionHasErrors($field);
})->with([
    [['target' => 'App\\Models\\User'], 'target'],
    [['action' => 'x'], 'action'],
    [['from' => '2026-12-23', 'to' => '2026-12-22'], 'to'],
]);

test('50件ごとに分け、条件を引き継いで次のページへ進める', function () {
    foreach (range(1, 51) as $i) {
        AuditLog::create(['actor_id' => $this->owner->id, 'action' => 'deleted', 'auditable_type' => HourlyWage::class, 'auditable_id' => 9999, 'before' => ['amount' => $i]]);
    }

    $response = $this->get(route('audit-logs.index', ['action' => 'deleted']));
    expect($response->inertiaProps('logs'))->toHaveCount(50)->and($response->inertiaProps('page.next'))->toContain('action=deleted');
    // 対象が残っていなくても表示できる
    $this->get($response->inertiaProps('page.next'))->assertInertia(fn ($page) => $page->has('logs', 1)->where('logs.0.subject', null));
});

test('オーナー以外は見られない', function (string $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))->get(route('audit-logs.index'))->assertForbidden();
})->with(['manager', 'staff']);
