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

    public function isAdmin(): bool
    {
        return $this !== self::Staff;
    }

    /**
     * 招待できるロール。オーナーは招待では増やせない。
     *
     * @return list<self>
     */
    public function invitableRoles(): array
    {
        return match ($this) {
            self::Owner => [self::Manager, self::Staff],
            self::Manager => [self::Staff],
            self::Staff => [],
        };
    }
}
