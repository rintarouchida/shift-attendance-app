<?php

namespace App\Models;

use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(AuditObserver::class)]
class Shift extends Model
{
    protected $fillable = ['shift_week_id', 'user_id', 'start_at', 'end_at'];

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime'];
    }

    /** 例：12月28日(月) 18:00〜翌01:00 */
    public function label(): string
    {
        return $this->start_at->isoFormat('M月D日(ddd) HH:mm').'〜'
            .($this->end_at->isSameDay($this->start_at) ? '' : '翌').$this->end_at->format('H:i');
    }

    /** @return BelongsTo<ShiftWeek, $this> */
    public function shiftWeek(): BelongsTo
    {
        return $this->belongsTo(ShiftWeek::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
