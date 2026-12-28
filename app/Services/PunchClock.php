<?php

namespace App\Services;

use App\Enums\PunchAction;
use App\Models\Attendance;
use App\Models\PunchTerminal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** 店舗端末からの出勤・退勤を、サーバーの時刻で記録する。 */
class PunchClock
{
    /** 出勤からこの時間がたっても退勤がなければ、退勤の打刻忘れとみなす。 */
    public const FORGOTTEN_AFTER_HOURS = 16;

    public function __construct(private AuditLogger $logger) {}

    /** @return array{attendance: Attendance, has_forgotten: bool} */
    public function punch(User $user, PunchTerminal $terminal, PunchAction $action): array
    {
        // 端末ではログインしていないため、打刻した本人を監査ログの操作者にする
        return $this->logger->actingAs($user, fn (): array => DB::transaction(function () use ($user, $terminal, $action): array {
            // 出勤中の行がまだないときの同時打刻も防ぐため、先にユーザーの行をロックする
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $now = now()->startOfMinute();
            $open = Attendance::whereBelongsTo($user)->whereNull('clock_out_at')->latest('clock_in_at')->lockForUpdate()->first();
            $isForgotten = $open !== null && $open->clock_in_at->addHours(self::FORGOTTEN_AFTER_HOURS) <= $now;
            $working = $isForgotten ? null : $open;

            $attendance = match ($action) {
                PunchAction::ClockIn => $this->clockIn($user, $terminal, $working),
                PunchAction::ClockOut => $this->clockOut($working, $isForgotten),
            };

            return ['attendance' => $attendance, 'has_forgotten' => $isForgotten];
        }));
    }

    private function clockIn(User $user, PunchTerminal $terminal, ?Attendance $working): Attendance
    {
        if ($working !== null) {
            throw ValidationException::withMessages([
                'action' => 'すでに出勤しています（'.$working->clock_in_at->format('H:i').'に出勤）。',
            ]);
        }

        $now = now()->startOfMinute();

        return Attendance::create([
            'user_id' => $user->id,
            'work_date' => $now->toDateString(),
            'clock_in_at' => $now,
            'punch_terminal_id' => $terminal->id,
        ]);
    }

    private function clockOut(?Attendance $working, bool $isForgotten): Attendance
    {
        if ($working === null) {
            throw ValidationException::withMessages(['action' => $isForgotten
                ? '前回の出勤から'.self::FORGOTTEN_AFTER_HOURS.'時間以上たっているため、退勤できません。ログインして、出退勤の修正を申請してください。'
                : '出勤の記録がありません。先に「出勤」を押してください。',
            ]);
        }

        $working->update(['clock_out_at' => now()->startOfMinute()]);

        return $working;
    }
}
