<?php

namespace App\Models;

use App\Enums\ShiftWeekStatus;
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
}
