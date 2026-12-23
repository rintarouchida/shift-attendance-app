<?php

namespace App\Enums;

enum PunchAction: string
{
    case ClockIn = 'clock_in';
    case ClockOut = 'clock_out';
}
