<?php

namespace PigeonSoft\AttendanceSync\Enums;

use PigeonSoft\AttendanceSync\Concerns\ArrayableEnum;

enum AttendanceLogStatus: string
{
    use ArrayableEnum;

    case PENDING = 'pending';
    case PRESENT = 'present';
    case ABSENT = 'absent';
    case ON_LEAVE = 'on_leave';
    case HALF_DAY = 'half_day';
    case UNKNOWN = 'unknown';
    case WEEKEND = 'weekend';

    /**
     * Get a human-readable label for each case.
     */
    public function label(): string
    {
        return match ($this) {
            self::PRESENT => 'Present',
            self::ABSENT => 'Absent',
            self::ON_LEAVE => 'On Leave',
            self::HALF_DAY => 'Half Day',
            self::PENDING => 'Pending',
            self::UNKNOWN => 'Unknown',
            self::WEEKEND => 'Weekend',
        };
    }

    /**
     * Get a color for each case.
     */
    public function color(): string
    {
        return match ($this) {
            self::PRESENT => 'green',
            self::ABSENT => 'red',
            self::ON_LEAVE => 'purple',
            self::HALF_DAY => 'violet',
            self::PENDING => 'blue',
            self::UNKNOWN => 'gray',
            self::WEEKEND => 'velvet',
        };
    }
}
