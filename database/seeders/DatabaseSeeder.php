<?php

namespace Database\Seeders;

use App\Enums\CorrectionStatus;
use App\Enums\Role;
use App\Enums\ShiftWeekStatus;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\PunchTerminal;
use App\Models\Shift;
use App\Models\ShiftWeek;
use App\Models\StaffingRequirement;
use App\Models\Store;
use App\Models\User;
use App\Support\DemoAccounts;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * デモ用の初期データ。
 *
 * 毎晩リセットしても画面が空にならないよう、日付はすべて実行日を基準に決める。
 * 先週・今週は公開済み、来週は希望だけが出ている下書きの状態にする。
 */
class DatabaseSeeder extends Seeder
{
    /** 初期データの投入は操作ではないため、監査ログに残さない。 */
    use WithoutModelEvents;

    private const PIN = '1234';

    private const STAFF = [
        // 氏名, 時給, 開始時, 勤務時間数
        ['佐藤 美咲', 1200, 10, 9],
        ['鈴木 大輔', 1300, 16, 9],
        ['高橋 結衣', 1150, 10, 5],
        ['田中 翔太', 1150, 17, 5],
        ['伊藤 さくら', 1150, 10, 5],
        ['渡辺 健', 1200, 18, 7],
        ['山本 彩', 1150, 11, 6],
        ['中村 蓮', 1150, 17, 6],
        ['小林 陽菜', 1150, 11, 4],
        ['加藤 悠斗', 1200, 18, 5],
    ];

    public function run(): void
    {
        Store::create(['name' => 'デモ食堂', 'closing_day' => null]);

        $password = Hash::make(DemoAccounts::PASSWORD);
        $pin = Hash::make(self::PIN);

        $owner = $this->user('山田 太郎', DemoAccounts::OWNER, Role::Owner, '1001', $password, $pin);
        $this->user('吉田 恵子', DemoAccounts::MANAGER, Role::Manager, '1002', $password, $pin);

        $staff = [];
        foreach (self::STAFF as $i => [$name, $wage]) {
            $email = $i === 0 ? DemoAccounts::STAFF : 'staff'.($i + 1).'@example.com';
            $user = $this->user($name, $email, Role::Staff, (string) (2001 + $i), $password, $pin);
            $user->hourlyWages()->create(['amount' => $wage, 'effective_from' => today()->subYear()->startOfMonth()]);
            $staff[] = $user;
        }

        $this->staffingRequirements();

        $terminal = PunchTerminal::create([
            'name' => 'レジ横タブレット',
            'token_hash' => hash('sha256', Str::random(64)),
            'registered_by' => $owner->id,
        ]);

        $thisWeek = CarbonImmutable::now()->startOfWeek(CarbonImmutable::MONDAY);
        $this->week($thisWeek->subWeek(), $staff, ShiftWeekStatus::Published);
        $this->week($thisWeek, $staff, ShiftWeekStatus::Published);
        $this->week($thisWeek->addWeek(), $staff, ShiftWeekStatus::Draft);

        $this->attendances($terminal);
        $this->corrections($staff);
    }

    private function user(string $name, string $email, Role $role, string $code, string $password, string $pin): User
    {
        $user = new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => $password,
            'role' => $role,
            'staff_code' => $code,
            'pin_hash' => $pin,
            'is_active' => true,
        ])->save();

        return $user;
    }

    /** 営業時間は 10〜23 時。週末の夜は人手が足りず、不足警告が出る人数にしておく。 */
    private function staffingRequirements(): void
    {
        foreach (range(0, 6) as $day) {
            $weekend = in_array($day, [0, 6], true);

            foreach (range(10, 22) as $hour) {
                StaffingRequirement::create([
                    'day_of_week' => $day,
                    'hour' => $hour,
                    'required_count' => match (true) {
                        $hour >= 11 && $hour < 14, $hour >= 18 && $hour < 21 => $weekend ? 5 : 3,
                        default => 2,
                    },
                ]);
            }
        }
    }

    /** @param list<User> $staff */
    private function week(CarbonImmutable $monday, array $staff, ShiftWeekStatus $status): void
    {
        $published = $status === ShiftWeekStatus::Published;

        $week = ShiftWeek::create([
            'week_start_date' => $monday,
            // 前週の水曜 23:59。来週分は受付中に見せるため、過ぎていれば今日以降に延ばす
            'submission_deadline_at' => $published
                ? $monday->subDays(5)->setTime(23, 59)
                : $monday->subDays(5)->max(today()->addDay())->setTime(23, 59),
            'status' => $status,
            'published_at' => $published ? $monday->subDays(3)->setTime(12, 0) : null,
        ]);

        foreach ($staff as $i => $user) {
            // 来週分は最後の 3 人を未提出にしておく
            if (! $published && $i >= 7) {
                continue;
            }

            [, , $startHour, $hours] = self::STAFF[$i];
            $week->submissions()->create([
                'user_id' => $user->id,
                'submitted_at' => $monday->subDays(6)->setTime(12, 0)->min(now()),
            ]);

            foreach (range(0, 6) as $day) {
                // 週 2 日を休みにし、休みの曜日を人ごとにずらす
                if (in_array(($day + $i) % 7, [0, 1], true)) {
                    continue;
                }

                $start = $monday->addDays($day)->setTime($startHour, 0);
                $end = $start->addHours($hours);

                $week->availabilities()->create([
                    'user_id' => $user->id,
                    'start_at' => $start,
                    'end_at' => $end,
                ]);

                // 希望を出した日のうち 1 日は、シフトに入らない
                if ($published && ($day + $i) % 7 !== 2) {
                    $week->shifts()->create([
                        'user_id' => $user->id,
                        'start_at' => $start,
                        'end_at' => $end,
                    ]);
                }
            }
        }
    }

    /** 始まっているシフトの分だけ、数分ずれた打刻を作る。まだ終わっていなければ勤務中にする。 */
    private function attendances(PunchTerminal $terminal): void
    {
        $shifts = Shift::where('start_at', '<=', now())->orderBy('id')->get();

        foreach ($shifts as $n => $shift) {
            $clockOut = $shift->end_at->addMinutes($n % 6);

            Attendance::create([
                'user_id' => $shift->user_id,
                'work_date' => $shift->start_at->toDateString(),
                'clock_in_at' => $shift->start_at->subMinutes($n % 8),
                'clock_out_at' => $clockOut <= now() ? $clockOut : null,
                'punch_terminal_id' => $terminal->id,
            ]);
        }
    }

    /** @param list<User> $staff */
    private function corrections(array $staff): void
    {
        // 退勤時刻の誤り
        $attendance = $staff[0]->attendances()->orderBy('work_date')->firstOrFail();
        AttendanceCorrection::create([
            'attendance_id' => $attendance->id,
            'user_id' => $staff[0]->id,
            'requested_clock_in_at' => $attendance->clock_in_at,
            'requested_clock_out_at' => $attendance->clock_out_at?->addMinutes(30),
            'reason' => '閉店作業を手伝ったあと、退勤の時刻を早く記録してしまいました。',
            'status' => CorrectionStatus::Pending,
        ]);

        // 打刻忘れ（打刻がない日）
        $forgotten = $staff[3]->attendances()->orderBy('work_date')->firstOrFail();
        AttendanceCorrection::create([
            'attendance_id' => null,
            'user_id' => $staff[3]->id,
            'requested_clock_in_at' => $forgotten->clock_in_at->setSecond(0),
            'requested_clock_out_at' => $forgotten->clock_out_at,
            'reason' => '出勤と退勤の両方で、記録するのを忘れました。',
            'status' => CorrectionStatus::Pending,
        ]);
        $forgotten->delete();
    }
}
