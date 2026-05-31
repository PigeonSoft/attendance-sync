<?php

namespace PigeonSoft\AttendanceSync\Enums;

use PigeonSoft\AttendanceSync\Concerns\ArrayableEnum;

enum CheckoutStatus: string
{
    use ArrayableEnum;

    case IN_TIME = 'in_time';
    case EARLY = 'early';
    case ABSENT = 'absent';
    case NOT_CHECKED_OUT = 'not_checked_out';
    case PENDING = 'pending';
    case UNKNOWN = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::IN_TIME => 'In Time',
            self::EARLY => 'Early',
            self::ABSENT => 'Absent',
            self::NOT_CHECKED_OUT => 'Not Checked Out',
            self::PENDING => 'Pending',
            self::UNKNOWN => 'Unknown',
        };
    }
}
