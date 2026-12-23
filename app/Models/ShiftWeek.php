<?php

namespace App\Models;

use App\Enums\ShiftWeekStatus;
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

    public static function label(CarbonInterface $monday): string
    {
        return $monday->isoFormat('M月D日').'〜'.$monday->addDays(6)->isoFormat('M月D日').'の週';
    }
}
