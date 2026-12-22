<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    protected $fillable = ['name', 'closing_day'];

    protected function casts(): array
    {
        return ['closing_day' => 'integer'];
    }
}
