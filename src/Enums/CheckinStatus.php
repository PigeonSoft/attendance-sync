<?php

namespace PigeonSoft\AttendanceSync\Enums;

use PigeonSoft\AttendanceSync\Concerns\ArrayableEnum;

enum CheckinStatus: string
{
    use ArrayableEnum;

    case IN_TIME = 'in_time';
    case LATE = 'late';
    case ABSENT = 'absent';
    case HALF_DAY = 'half_day';
    case UNKNOWN = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::IN_TIME => 'In Time',
            self::LATE => 'Late',
            self::ABSENT => 'Absent',
            self::HALF_DAY => 'Half Day',
            self::UNKNOWN => 'Unknown',
        };
    }
}
