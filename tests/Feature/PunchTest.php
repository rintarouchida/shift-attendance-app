<?php

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\PunchTerminal;
use App\Models\User;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-23 17:58:42'));
    $this->staff = User::factory()->create(['staff_code' => '2001', 'pin_hash' => '1234']);
    $this->terminal = PunchTerminal::create([
        'name' => 'レジ横', 'token_hash' => PunchTerminal::hashToken('terminal-token'), 'registered_by' => User::factory()->owner()->create()->id,
    ]);
    $this->withCookie(PunchTerminal::COOKIE, 'terminal-token')->withCredentials();
});

function punch(string $action, array $input = [])
{
    return test()->postJson(route('punch.store'), ['staff_code' => '2001', 'pin' => '1234', 'action' => $action, ...$input]);
}

test('端末から出退勤でき、サーバーの時刻を秒を切り捨てて記録する', function () {
    punch('clock_in')->assertOk()->assertJson(['name' => $this->staff->name, 'action' => 'clock_in', 'time' => '17:58', 'has_forgotten' => false]);

    $this->travelTo(CarbonImmutable::parse('2026-12-24 01:03:20'));
    punch('clock_out', ['time' => '23:00'])->assertOk()->assertJson(['action' => 'clock_out', 'time' => '01:03']);

    $attendance = Attendance::sole();
    expect($attendance->work_date->toDateString())->toBe('2026-12-23')
        ->and($attendance->clock_in_at->toDateTimeString())->toBe('2026-12-23 17:58:00')
        ->and($attendance->clock_out_at->toDateTimeString())->toBe('2026-12-24 01:03:00')
        ->and($attendance->punch_terminal_id)->toBe($this->terminal->id)
        ->and($this->terminal->refresh()->last_used_at->toDateTimeString())->toBe('2026-12-24 01:03:20');
    $this->assertGuest();
});

test('打刻した本人を監査ログの操作者にする', function () {
    punch('clock_in');
    punch('clock_out');

    expect(AuditLog::pluck('actor_id', 'action')->all())->toBe(['created' => $this->staff->id, 'updated' => $this->staff->id]);
});

test('二重の出勤と、出勤前の退勤を弾く', function () {
    punch('clock_out')->assertJsonValidationErrors('action');
    punch('clock_in')->assertOk();
    punch('clock_in')->assertJsonValidationErrors(['action' => 'すでに出勤しています（17:58に出勤）。']);
    punch('clock_out')->assertOk();
    punch('clock_out')->assertJsonValidationErrors('action');
    // 退勤したあとは、同じ日にもう一度出勤できる
    punch('clock_in')->assertOk();

    expect(Attendance::count())->toBe(2);
});

test('退勤忘れは、出勤から16時間を境に扱いを変える', function (string $now, bool $forgotten) {
    punch('clock_in')->assertOk();
    $this->travelTo(CarbonImmutable::parse($now));

    $forgotten
        ? punch('clock_out')->assertJsonValidationErrors(['action' => '修正を申請'])
        : punch('clock_out')->assertOk();
    punch('clock_in')->assertOk()->assertJson(['has_forgotten' => $forgotten]);

    $first = Attendance::orderBy('id')->first();
    expect($first->clock_out_at === null)->toBe($forgotten);

    // 新しい出勤に対しては、いつもどおり退勤できる
    punch('clock_out')->assertOk();
    expect(Attendance::whereNull('clock_out_at')->count())->toBe($forgotten ? 1 : 0);
})->with([['2026-12-24 09:57:59', false], ['2026-12-24 09:58:00', true]]);

test('PINを5回間違えると、その番号だけを5分間ロックする', function () {
    User::factory()->create(['staff_code' => '2002', 'pin_hash' => '5678']);

    foreach (range(1, 4) as $i) {
        punch('clock_in', ['pin' => '0000'])->assertJsonValidationErrors(['pin' => 'まちがっています']);
    }
    punch('clock_in', ['pin' => '0000'])->assertJsonValidationErrors(['pin' => '今は使えません']);
    punch('clock_in')->assertJsonValidationErrors(['pin' => '今は使えません']);
    punch('clock_in', ['staff_code' => '2002', 'pin' => '5678'])->assertOk();

    $this->travel(299)->seconds();
    punch('clock_in')->assertJsonValidationErrors(['pin' => '今は使えません']);
    $this->travel(2)->seconds();
    punch('clock_in')->assertOk();
});

test('正しいPINを入れると、間違えた回数は消える', function () {
    foreach (['clock_in', 'clock_out'] as $action) {
        foreach (range(1, 4) as $i) {
            punch($action, ['pin' => '0000']);
        }
        punch($action)->assertOk();
    }
});

test('無効化された人とPINがない人は打刻できず、存在しない番号と同じ表示になる', function () {
    User::factory()->inactive()->create(['staff_code' => '2002', 'pin_hash' => '1234']);
    User::factory()->create(['staff_code' => '2003', 'pin_hash' => null]);

    $messages = array_map(
        fn (string $code) => punch('clock_in', ['staff_code' => $code])->assertUnprocessable()->json('errors.pin.0'),
        ['2002', '2003', '9999'],
    );
    expect(array_unique($messages))->toHaveCount(1)->and(Attendance::count())->toBe(0);
});

test('オーナーと店長も打刻できる', function (string $role) {
    User::factory()->create(['role' => $role, 'staff_code' => '1009', 'pin_hash' => '4321']);

    punch('clock_in', ['staff_code' => '1009', 'pin' => '4321'])->assertOk();
})->with(['owner', 'manager']);

test('登録した端末だけが打刻画面を開ける', function () {
    $this->get(route('punch.show'))->assertOk()
        ->assertCookie(PunchTerminal::COOKIE, 'terminal-token')
        ->assertInertia(fn ($page) => $page->component('punch/show')->where('terminalName', 'レジ横'));

    $this->terminal->update(['revoked_at' => now()]);
    $this->get(route('punch.show'))->assertForbidden()->assertInertia(fn ($page) => $page->component('punch/unregistered'));
    punch('clock_in')->assertForbidden();

    $this->withCookie(PunchTerminal::COOKIE, 'unknown')->get(route('punch.show'))->assertForbidden();
    expect(Attendance::count())->toBe(0);
});
