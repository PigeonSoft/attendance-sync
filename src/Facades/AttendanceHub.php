<?php

namespace PigeonSoft\AttendanceSync\Facades;

use Illuminate\Support\Facades\Facade;
use PigeonSoft\AttendanceSync\Services\AttendanceManager;

/**
 * @method static array getAttendance(?string $date = null, ?string $driver = null)
 * @method static \PigeonSoft\AttendanceSync\Contracts\AttendanceDriver driver(?string $name = null)
 *
 * @see AttendanceManager
 */
class AttendanceHub extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AttendanceManager::class;
    }
}
