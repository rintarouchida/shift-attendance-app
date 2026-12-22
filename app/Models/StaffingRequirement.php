<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffingRequirement extends Model
{
    protected $fillable = ['day_of_week', 'hour', 'required_count'];

    protected function casts(): array
    {
        return ['day_of_week' => 'integer', 'hour' => 'integer', 'required_count' => 'integer'];
    }
}
