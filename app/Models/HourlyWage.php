<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HourlyWage extends Model
{
    protected $fillable = ['user_id', 'amount', 'effective_from'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'effective_from' => 'date'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
