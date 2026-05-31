<?php

namespace PigeonSoft\AttendanceSync\Contracts;

use Carbon\Carbon;

/**
 * Contract the host application's staff/employee model must satisfy so the
 * attendance engine can resolve duty schedules, weekends and leave.
 *
 * The PigeonSoft\AttendanceSync\Concerns\HasAttendanceLogs trait provides a
 * complete default implementation of every method below.
 */
interface AttendanceStaff
{
    /**
     * The value stored in attendance_logs.staff_id (usually the primary key).
     */
    public function getAttendanceKey(): int|string;

    /**
     * The id reported by the fingerprint device for this person.
     */
    public function getFingerprintId(): int|string|null;

    /**
     * The weekday this person is off, as a lowercase 3-letter token
     * (mon, tue, wed, ...). Return null when there is no fixed weekend.
     */
    public function getWeekendDay(?string $date = null): ?string;

    /**
     * Whether the person is on approved leave on the given date.
     */
    public function isOnLeaveForDate(?string $date = null): bool;

    /**
     * Expected start of shift for the given date.
     */
    public function getDutyStartTime(?string $date = null): Carbon;

    /**
     * Time after which a check-in counts as "late".
     */
    public function getDutyLateTime(?string $date = null): Carbon;

    /**
     * Time after which a check-in counts as "half day".
     */
    public function getDutyHalfTime(?string $date = null): Carbon;

    /**
     * Expected end of shift for the given date.
     */
    public function getDutyEndTime(?string $date = null): Carbon;
}
