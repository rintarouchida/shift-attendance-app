<?php

namespace App\Enums;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\HourlyWage;
use App\Models\Shift;
use App\Models\User;

/** 監査ログの対象。画面の絞り込みと表示に使う。 */
enum AuditTarget: string
{
    case Shift = 'shift';
    case Attendance = 'attendance';
    case Correction = 'correction';
    case Wage = 'wage';
    case Role = 'role';

    /** @return class-string */
    public function modelClass(): string
    {
        return match ($this) {
            self::Shift => Shift::class,
            self::Attendance => Attendance::class,
            self::Correction => AttendanceCorrection::class,
            self::Wage => HourlyWage::class,
            self::Role => User::class,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Shift => 'シフト',
            self::Attendance => '出退勤',
            self::Correction => '出退勤の修正申請',
            self::Wage => '時給',
            self::Role => '役割',
        };
    }

    public static function labelFor(string $modelClass): string
    {
        foreach (self::cases() as $case) {
            if ($case->modelClass() === $modelClass) {
                return $case->label();
            }
        }

        return class_basename($modelClass);
    }
}
