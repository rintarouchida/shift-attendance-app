<?php

namespace App\Enums;

enum Role: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'オーナー',
            self::Manager => '店長',
            self::Staff => 'スタッフ',
        };
    }
}
