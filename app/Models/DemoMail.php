<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** デモ環境で、実際には送らなかったメール。 */
class DemoMail extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['recipients', 'subject', 'html'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
