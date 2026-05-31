<?php

namespace PigeonSoft\AttendanceSync\Services;

use InvalidArgumentException;
use PigeonSoft\AttendanceSync\Contracts\AttendanceDriver;

class AttendanceManager
{
    /** @var array<string, AttendanceDriver> */
    protected array $resolved = [];

    /**
     * Pull attendance punches using the given (or default) driver.
     *
     * @return array{data?: array<int, array<string, mixed>>}
     */
    public function getAttendance(?string $date = null, ?string $driver = null): array
    {
        return $this->driver($driver)->getAttendance($date);
    }

    public function driver(?string $name = null): AttendanceDriver
    {
        $name ??= config('attendance-sync.default');

        return $this->resolved[$name] ??= $this->resolve($name);
    }

    protected function resolve(string $name): AttendanceDriver
    {
        $config = config("attendance-sync.drivers.{$name}");

        if (empty($config) || empty($config['driver'])) {
            throw new InvalidArgumentException("Attendance driver [{$name}] is not configured.");
        }

        $driver = app($config['driver'], ['config' => $config]);

        if (! $driver instanceof AttendanceDriver) {
            throw new InvalidArgumentException(
                "Driver [{$config['driver']}] must implement ".AttendanceDriver::class
            );
        }

        return $driver;
    }
}
