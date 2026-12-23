<?php

namespace App\Notifications;

class ShiftChanged extends ShiftPublished
{
    protected function title(): string
    {
        return 'シフトが変更されました';
    }
}
