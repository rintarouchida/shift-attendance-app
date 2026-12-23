<?php

namespace App\Models;

use App\Enums\CorrectionStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCorrection extends Model
{
    protected $fillable = ['attendance_id', 'user_id', 'requested_clock_in_at', 'requested_clock_out_at', 'reason', 'status', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return ['requested_clock_in_at' => 'datetime', 'requested_clock_out_at' => 'datetime', 'status' => CorrectionStatus::class, 'reviewed_at' => 'datetime'];
    }

    /** 例：12月23日(水) 10:00〜15:00 */
    public function label(): string
    {
        return self::range($this->requested_clock_in_at, $this->requested_clock_out_at);
    }

    /**
     * 一覧に表示する内容。
     *
     * @return array{id: int, requested: string, current: string|null, reason: string, status: CorrectionStatus, created_at: string|null, reviewed_at: string|null}
     */
    public function summary(): array
    {
        // 処理後は勤怠が書き換わっているため、元の打刻は申請中だけ表示する
        $attendance = $this->status === CorrectionStatus::Pending ? $this->attendance : null;

        return [
            'id' => $this->id,
            'requested' => $this->label(),
            'current' => $attendance === null ? null : self::range($attendance->clock_in_at, $attendance->clock_out_at),
            'reason' => $this->reason,
            'status' => $this->status,
            'created_at' => $this->created_at?->isoFormat('M月D日(ddd) HH:mm'),
            'reviewed_at' => $this->reviewed_at?->isoFormat('M月D日(ddd) HH:mm'),
        ];
    }

    private static function range(CarbonImmutable $from, ?CarbonImmutable $to): string
    {
        return $from->isoFormat('M月D日(ddd) HH:mm').'〜'
            .($to === null ? '（退勤なし）' : ($to->isSameDay($from) ? '' : '翌').$to->format('H:i'));
    }

    /** @return BelongsTo<Attendance, $this> */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
