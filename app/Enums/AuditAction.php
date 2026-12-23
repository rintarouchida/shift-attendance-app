<?php

namespace App\Enums;

enum AuditAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Created => '作成',
            self::Updated => '変更',
            self::Deleted => '削除',
            self::Approved => '承認',
            self::Rejected => '却下',
        };
    }
}
