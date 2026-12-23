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
