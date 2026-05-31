<?php

namespace PigeonSoft\AttendanceSync\Contracts;

/**
 * A pull driver fetches raw punches from a remote service. The returned array
 * is expected to contain a "data" key holding the list of punch rows.
 */
interface AttendanceDriver
{
    /**
     * @return array{data?: array<int, array<string, mixed>>}
     */
    public function getAttendance(?string $date = null): array;
}
