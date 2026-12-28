<?php

namespace App\Services;

use App\Enums\CorrectionStatus;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\User;
use App\Notifications\CorrectionRequested;
use App\Notifications\CorrectionReviewed;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/** 打刻修正の申請、承認、却下。 */
class CorrectionService
{
    public function __construct(private AuditLogger $logger) {}

    public function request(User $user, ?Attendance $attendance, CarbonImmutable $clockIn, ?CarbonImmutable $clockOut, string $reason): AttendanceCorrection
    {
        $correction = DB::transaction(function () use ($user, $attendance, $clockIn, $clockOut, $reason): AttendanceCorrection {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($attendance?->corrections()->where('status', CorrectionStatus::Pending)->exists()) {
                throw ValidationException::withMessages(['reason' => 'この出退勤の記録は、すでに修正を申請中です。結果が出てから申請してください。']);
            }

            $this->ensureNoOverlap($user->id, $attendance?->id, $clockIn, $clockOut);

            return AttendanceCorrection::create([
                'attendance_id' => $attendance?->id,
                'user_id' => $user->id,
                'requested_clock_in_at' => $clockIn,
                'requested_clock_out_at' => $clockOut,
                'reason' => $reason,
                'status' => CorrectionStatus::Pending,
            ]);
        });

        Notification::send(User::admins()->whereKeyNot($user->id)->get(), new CorrectionRequested($correction));

        return $correction;
    }

    public function approve(AttendanceCorrection $correction, User $reviewer): void
    {
        $this->review($correction, $reviewer, CorrectionStatus::Approved);
    }

    public function reject(AttendanceCorrection $correction, User $reviewer): void
    {
        $this->review($correction, $reviewer, CorrectionStatus::Rejected);
    }

    private function review(AttendanceCorrection $correction, User $reviewer, CorrectionStatus $status): void
    {
        DB::transaction(function () use ($correction, $reviewer, $status): void {
            // 打刻と同じ順でロックし、承認中の打刻や二重の承認を防ぐ
            User::whereKey($correction->user_id)->lockForUpdate()->firstOrFail();
            $correction = AttendanceCorrection::whereKey($correction->id)->lockForUpdate()->firstOrFail();

            if ($correction->status !== CorrectionStatus::Pending) {
                throw ValidationException::withMessages(['correction' => 'この申請は、すでに承認か却下がされています。']);
            }

            if ($status === CorrectionStatus::Approved) {
                $this->apply($correction);
            }

            $correction->update(['status' => $status, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now()]);

            $this->logger->record($status->value, $correction, ['status' => CorrectionStatus::Pending->value], [
                'status' => $status->value,
                'user_id' => $correction->user_id,
                'attendance_id' => $correction->attendance_id,
                ...($correction->user_id === $reviewer->id ? ['self_approved' => true] : []),
            ], $reviewer);
        });

        $applicant = $correction->user;
        if ($applicant->is_active && ! $applicant->is($reviewer)) {
            $applicant->notify(new CorrectionReviewed($correction->refresh()));
        }
    }

    /** 承認された時刻で勤怠を確定する。元の打刻は AuditObserver が監査ログに残す。 */
    private function apply(AttendanceCorrection $correction): void
    {
        $clockIn = $correction->requested_clock_in_at;
        $attendance = $correction->attendance_id === null
            ? new Attendance(['user_id' => $correction->user_id])
            : Attendance::whereKey($correction->attendance_id)->lockForUpdate()->firstOrFail();

        // 勤務中に出勤時刻だけを申請し、承認までに退勤した場合は、打刻した退勤を残す
        $clockOut = $correction->requested_clock_out_at ?? $attendance->clock_out_at;

        if ($clockOut !== null && $clockOut < $clockIn) {
            throw ValidationException::withMessages(['correction' => '退勤が出勤より前になるため、承認できません。']);
        }

        $this->ensureNoOverlap($correction->user_id, $correction->attendance_id, $clockIn, $clockOut, 'correction');

        $attendance->fill(['work_date' => $clockIn->toDateString(), 'clock_in_at' => $clockIn, 'clock_out_at' => $clockOut])->save();

        if ($correction->attendance_id === null) {
            $correction->attendance_id = $attendance->id;
        }
    }

    /** 同じ人の、ほかの勤務と時間が重ならないことを確かめる。 */
    private function ensureNoOverlap(int $userId, ?int $exceptId, CarbonImmutable $clockIn, ?CarbonImmutable $clockOut, string $field = 'start'): void
    {
        $overlaps = Attendance::where('user_id', $userId)
            ->when($exceptId !== null, fn (Builder $query) => $query->whereKeyNot($exceptId))
            ->when($clockOut !== null, fn (Builder $query) => $query->where('clock_in_at', '<', $clockOut))
            // 退勤のない記録は終わりが分からないため、出勤の時刻だけで判定する
            ->where(fn (Builder $query) => $query
                ->where('clock_out_at', '>', $clockIn)
                ->orWhere(fn (Builder $open) => $open->whereNull('clock_out_at')->where('clock_in_at', '>=', $clockIn)))
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages([$field => 'ほかの出退勤の記録と時間が重なっています。']);
        }
    }
}
