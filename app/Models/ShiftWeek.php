<?php

namespace App\Models;

use App\Enums\ShiftWeekStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShiftWeek extends Model
{
    protected $fillable = ['week_start_date', 'submission_deadline_at', 'status', 'published_at'];

    protected function casts(): array
    {
        return ['week_start_date' => 'date', 'submission_deadline_at' => 'datetime', 'status' => ShiftWeekStatus::class, 'published_at' => 'datetime'];
    }

    /** @return HasMany<ShiftAvailability, $this> */
    public function availabilities(): HasMany
    {
        return $this->hasMany(ShiftAvailability::class);
    }

    /** @return HasMany<Shift, $this> */
    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    /** @return HasMany<ShiftSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(ShiftSubmission::class);
    }

    /** 締め切りの時刻は、その 1 分間の終わりまで受け付ける（23:59 なら 23:59:59 まで）。 */
    public function isAcceptingSubmissions(): bool
    {
        return $this->status === ShiftWeekStatus::Draft
            && $this->submission_deadline_at !== null
            && now()->startOfMinute() <= $this->submission_deadline_at;
    }

    /** 保存時に、画面を開いたあとの変更を見つけるための版。 */
    public function shiftsVersion(): string
    {
        return self::version($this->status, $this->shifts()->orderBy('id')->get()
            ->map(fn (Shift $shift): array => [$shift->id, $shift->user_id, (string) $shift->start_at, (string) $shift->end_at])
            ->all());
    }

    /** まだ作られていない週の版。 */
    public static function emptyVersion(): string
    {
        return self::version(ShiftWeekStatus::Draft, []);
    }

    /** @param array<int, list<int|string>> $shifts */
    private static function version(ShiftWeekStatus $status, array $shifts): string
    {
        return hash('sha256', (string) json_encode([$status->value, $shifts]));
    }

    /** URLの日付を対象週の月曜日として読む。月曜日以外や存在しない日付は 404 にする。 */
    public static function parseStartOrFail(string $value): CarbonImmutable
    {
        $date = CarbonImmutable::hasFormat($value, 'Y-m-d') ? CarbonImmutable::parse($value) : null;
        abort_unless($date?->toDateString() === $value && $date->isMonday(), 404);

        return $date;
    }

    public static function label(CarbonInterface $monday): string
    {
        return $monday->isoFormat('M月D日').'〜'.$monday->addDays(6)->isoFormat('M月D日').'の週';
    }
}
