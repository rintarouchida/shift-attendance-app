<?php

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\ShiftWeek;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

test('シフトの作成・変更・削除を、変更前後の値つきで記録する', function () {
    $user = User::factory()->create();
    $shift = ShiftWeek::create(['week_start_date' => '2026-12-21'])->shifts()->create([
        'user_id' => $user->id, 'start_at' => '2026-12-21 10:00', 'end_at' => '2026-12-21 15:00',
    ]);
    $shift->update(['end_at' => '2026-12-21 16:00']);
    $shift->delete();

    [$created, $updated, $deleted] = AuditLog::orderBy('id')->get()->all();
    expect($created->action)->toBe('created')
        ->and($created->before)->toBeNull()
        ->and($created->after)->toMatchArray(['user_id' => $user->id])
        ->and($updated->before)->toBe(['end_at' => '2026-12-21 15:00:00'])
        ->and($updated->after)->toBe(['end_at' => '2026-12-21 16:00:00'])
        ->and($deleted->action)->toBe('deleted')
        ->and($deleted->before)->toMatchArray(['end_at' => '2026-12-21 16:00:00'])
        ->and($deleted->after)->toBeNull();
});

test('打刻の変更を記録し、値が変わらない保存は記録しない', function () {
    $attendance = Attendance::create([
        'user_id' => User::factory()->create()->id, 'work_date' => '2026-12-21', 'clock_in_at' => '2026-12-21 10:00',
    ]);
    $attendance->save();
    $attendance->update(['clock_out_at' => '2026-12-21 15:00']);

    expect(AuditLog::pluck('action')->all())->toBe(['created', 'updated']);
});

test('氏名やパスワードの変更は監査ログに残さない', function () {
    User::factory()->create()->update(['name' => '改名', 'password' => 'changed-password']);

    expect(AuditLog::count())->toBe(0);
});

test('監査ログの控えを audit チャンネルに出し、ロールバックした変更は出さない', function () {
    $user = User::factory()->create();
    $channel = Log::spy();
    $channel->shouldReceive('channel')->with('audit')->andReturnSelf();

    $create = fn () => $user->hourlyWages()->create(['amount' => 1200, 'effective_from' => '2026-12-01']);

    rescue(fn () => DB::transaction(function () use ($create) {
        $create();
        throw new RuntimeException;
    }), report: false);
    expect(AuditLog::count())->toBe(0);
    $channel->shouldNotHaveReceived('info');

    DB::transaction($create);
    $channel->shouldHaveReceived('info')->once();
});

test('audit チャンネルは日別に出力し、自動削除しない', function () {
    $audit = (require config_path('logging.php'))['channels']['audit'];

    expect($audit['driver'])->toBe('daily')->and($audit['days'])->toBe(0);
});

test('初期データの投入は監査ログに残さない', function () {
    $this->seed(DatabaseSeeder::class);

    expect(AuditLog::count())->toBe(0);
});
