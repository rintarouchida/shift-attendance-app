<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\HourlyWage;
use App\Models\User;

test('スタッフ一覧はオーナーと店長だけが開け、時給とPINを含まない', function () {
    $staff = User::factory()->create(['pin_hash' => '1234']);
    $staff->hourlyWages()->create(['amount' => 1234, 'effective_from' => today()]);

    $this->actingAs($staff)->get(route('staff.index'))->assertForbidden();
    $this->actingAs(User::factory()->owner()->create())->get(route('staff.index'))->assertOk();

    $response = $this->actingAs(User::factory()->manager()->create())->get(route('staff.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('staff/index')->has('staff', 3)->where('auth.can.viewStaff', true));
    $rows = json_encode($response->inertiaProps('staff'));
    expect($rows)->not->toContain('pin_hash')->not->toContain('1234')->not->toContain('wage');
});

test('スタッフ詳細と時給はオーナーだけが扱える', function () {
    $staff = User::factory()->create();
    $wage = ['amount' => 1200, 'effective_from' => '2026-12-01'];

    foreach ([User::factory()->manager()->create(), $staff] as $actor) {
        $this->actingAs($actor)->get(route('staff.show', $staff))->assertForbidden();
        $this->actingAs($actor)->post(route('staff.wages.store', $staff), $wage)->assertForbidden();
    }
    expect(HourlyWage::count())->toBe(0);

    $this->actingAs(User::factory()->owner()->create());
    $this->post(route('staff.wages.store', $staff), $wage)->assertRedirect(route('staff.show', $staff));
    $this->get(route('staff.show', $staff))->assertInertia(fn ($page) => $page
        ->component('staff/show')->where('wages.0.amount', 1200)->where('wages.0.effective_from', '2026/12/01'));
});

test('スタッフは自分の時給だけを見られ、店長は誰の時給も見られない', function () {
    [$staff, $other] = User::factory()->count(2)->create();
    $manager = User::factory()->manager()->create();

    expect($staff->can('viewWages', $staff))->toBeTrue()
        ->and($staff->can('viewWages', $other))->toBeFalse()
        ->and($manager->can('viewWages', $staff))->toBeFalse()
        ->and($manager->can('viewWages', $manager))->toBeFalse();
});

test('同じ適用開始日の時給は上書きし、変更前後の金額を監査ログに残す', function () {
    $owner = User::factory()->owner()->create();
    $staff = User::factory()->create();
    $this->actingAs($owner);

    foreach ([1200, 1250] as $amount) {
        $this->post(route('staff.wages.store', $staff), ['amount' => $amount, 'effective_from' => '2026-12-01']);
    }

    expect(HourlyWage::sole()->amount)->toBe(1250);
    $log = AuditLog::where('action', 'updated')->sole();
    expect($log->before)->toBe(['amount' => 1200])
        ->and($log->after)->toBe(['amount' => 1250])
        ->and($log->actor_id)->toBe($owner->id)
        ->and($log->ip_address)->toBe('127.0.0.1');
});

test('時給の入力値を検証する', function (array $input, string $field) {
    $this->actingAs(User::factory()->owner()->create())
        ->post(route('staff.wages.store', User::factory()->create()), [...['amount' => 1200, 'effective_from' => '2026-12-01'], ...$input])
        ->assertSessionHasErrors($field);
})->with([
    [['amount' => 0], 'amount'], [['amount' => '12.5'], 'amount'], [['amount' => 100000], 'amount'],
    [['effective_from' => '2026-02-30'], 'effective_from'],
]);

test('ロールの変更はオーナーだけができ、監査ログに残る', function () {
    $owner = User::factory()->owner()->create();
    $manager = User::factory()->manager()->create();
    $staff = User::factory()->create();

    $this->actingAs($manager)->patch(route('staff.role.update', $staff), ['role' => 'manager'])->assertForbidden();
    $this->actingAs($staff)->patch(route('staff.role.update', $staff), ['role' => 'manager'])->assertForbidden();

    $this->actingAs($owner)->patch(route('staff.role.update', $staff), ['role' => 'manager'])->assertRedirect();
    expect($staff->refresh()->role)->toBe(Role::Manager);
    $log = AuditLog::sole();
    expect([$log->actor_id, $log->auditable_id, $log->before, $log->after])
        ->toBe([$owner->id, $staff->id, ['role' => 'staff'], ['role' => 'manager']]);
});

test('オーナーのロールは変えられず、オーナーを増やすこともできない', function () {
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner);

    $this->patch(route('staff.role.update', $owner), ['role' => 'staff'])->assertForbidden();
    $this->patch(route('staff.role.update', User::factory()->create()), ['role' => 'owner'])->assertSessionHasErrors('role');
    expect(User::where('role', Role::Owner)->count())->toBe(1);
});

test('無効化できる相手は、操作する人のロールで決まる', function (string $actor, string $target, bool $allowed) {
    $target = User::factory()->create(['role' => $target]);

    $response = $this->actingAs(User::factory()->create(['role' => $actor]))->post(route('staff.deactivate', $target));

    $allowed ? $response->assertRedirect(route('staff.index')) : $response->assertForbidden();
    expect($target->refresh()->is_active)->toBe(! $allowed);
})->with([
    ['owner', 'owner', false], ['owner', 'manager', true], ['owner', 'staff', true],
    ['manager', 'owner', false], ['manager', 'manager', false], ['manager', 'staff', true],
    ['staff', 'owner', false], ['staff', 'manager', false], ['staff', 'staff', false],
]);

test('無効化を取り消せる相手は、無効化できる相手と同じ', function (string $actor, string $target, bool $allowed) {
    $target = User::factory()->inactive()->create(['role' => $target]);

    $response = $this->actingAs(User::factory()->create(['role' => $actor]))->post(route('staff.reactivate', $target));

    $allowed ? $response->assertRedirect(route('staff.index')) : $response->assertForbidden();
    expect($target->refresh()->is_active)->toBe($allowed);
})->with([
    ['owner', 'owner', false], ['owner', 'manager', true], ['owner', 'staff', true],
    ['manager', 'owner', false], ['manager', 'manager', false], ['manager', 'staff', true],
    ['staff', 'owner', false], ['staff', 'manager', false], ['staff', 'staff', false],
]);

test('無効化を取り消すと、再びログインできる', function () {
    $staff = User::factory()->inactive()->create();
    $this->actingAs(User::factory()->owner()->create())->post(route('staff.reactivate', $staff));
    auth()->logout();

    $this->post(route('login.store'), ['email' => $staff->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($staff);
});

test('自分自身は無効化できない', function () {
    foreach (['owner', 'manager'] as $role) {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->post(route('staff.deactivate', $user))->assertForbidden();
    }
});

test('ログイン中に無効化されると、次の操作でログアウトされる', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('未ログインではスタッフ管理を開けない', function () {
    $this->get(route('staff.index'))->assertRedirect(route('login'));
});
