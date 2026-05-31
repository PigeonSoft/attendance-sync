<?php

namespace PigeonSoft\AttendanceSync\Concerns;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PigeonSoft\AttendanceSync\Models\AttendanceLog;

/**
 * Default implementation of the AttendanceStaff contract. Add this trait to
 * the host application's staff/employee model and implement AttendanceStaff:
 *
 *     class Staff extends Authenticatable implements AttendanceStaff
 *     {
 *         use HasAttendanceLogs;
 *     }
 *
 * Duty times are read from the duty_start_time / duty_late_time /
 * duty_half_time / duty_end_time columns when present, otherwise the config
 * defaults are used. Weekend is read from the "weekend" column. Override any
 * method below to plug in your own logic (e.g. real leave management).
 */
trait HasAttendanceLogs
{
    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class, 'staff_id');
    }

    /**
     * Restrict a query to staff that should receive attendance logs. Override
     * to add your own filters (e.g. ->where('is_active', true)).
     */
    public function scopeAttendanceEligible(Builder $query): Builder
    {
        return $query->whereNotNull(config('attendance-sync.fingerprint_key', 'fingerprint_id'));
    }

    public function getAttendanceKey(): int|string
    {
        return $this->getKey();
    }

    public function getFingerprintId(): int|string|null
    {
        $key = config('attendance-sync.fingerprint_key', 'fingerprint_id');

        return $this->{$key} ?? $this->getKey();
    }

    public function getWeekendDay(?string $date = null): ?string
    {
        return $this->weekend ?? null;
    }

    public function isOnLeaveForDate(?string $date = null): bool
    {
        return false;
    }

    public function getDutyStartTime(?string $date = null): Carbon
    {
        return $this->resolveDutyTime('duty_start_time', config('attendance-sync.duty.start', '09:00'), $date);
    }

    public function getDutyLateTime(?string $date = null): Carbon
    {
        return $this->resolveDutyTime('duty_late_time', config('attendance-sync.duty.late', '09:30'), $date);
    }

    public function getDutyHalfTime(?string $date = null): Carbon
    {
        return $this->resolveDutyTime('duty_half_time', config('attendance-sync.duty.half', '12:00'), $date);
    }

    public function getDutyEndTime(?string $date = null): Carbon
    {
        return $this->resolveDutyTime('duty_end_time', config('attendance-sync.duty.end', '17:00'), $date);
    }

    protected function resolveDutyTime(string $field, string $default, ?string $date = null): Carbon
    {
        $day = $date ? Carbon::parse($date) : Carbon::today();
        $time = (isset($this->{$field}) && ! empty($this->{$field})) ? $this->{$field} : $default;

        return $day->copy()->setTimeFromTimeString($time);
    }
}
