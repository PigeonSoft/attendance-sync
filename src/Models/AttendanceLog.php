<?php

namespace PigeonSoft\AttendanceSync\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PigeonSoft\AttendanceSync\Concerns\HasColoredStatus;
use PigeonSoft\AttendanceSync\Enums\AttendanceLogStatus;
use PigeonSoft\AttendanceSync\Enums\CheckinStatus;
use PigeonSoft\AttendanceSync\Enums\CheckoutStatus;

class AttendanceLog extends Model
{
    use HasColoredStatus;

    protected $fillable = [
        'date',
        'staff_id',
        'attendance_id',
        'check_in',
        'check_out',
        'status',
        'in_status',
        'out_status',
        'over_time_start',
        'over_time_end',
        'over_time_hours',
        'late_hours',
    ];

    protected $appends = [
        'status_name',
        'status_color',
        'duration',
    ];

    protected $casts = [
        'status' => AttendanceLogStatus::class,
        'in_status' => CheckinStatus::class,
        'out_status' => CheckoutStatus::class,
        'over_time_hours' => 'float',
        'late_hours' => 'float',
        'duty_hours' => 'float',
        'check_in' => 'datetime:H:i',
        'check_out' => 'datetime:H:i',
        'over_time_start' => 'datetime:H:i',
        'over_time_end' => 'datetime:H:i',
    ];

    protected $perPage = 8;

    public function getTable()
    {
        return config('attendance-sync.tables.attendance_logs', 'attendance_logs');
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class, 'attendance_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(config('attendance-sync.staff_model'), 'staff_id');
    }

    protected function duration(): Attribute
    {
        return Attribute::make(
            get: function ($value, array $attributes) {
                return isset($attributes['check_out'], $attributes['check_in'])
                    ? Carbon::parse($attributes['check_out'])->diff(Carbon::parse($attributes['check_in']))->format('%H:%I')
                    : null;
            },
        );
    }

    /**
     * Calculate the check-in status based on staff duty configuration.
     */
    public function calculateInStatus(): CheckinStatus
    {
        if (! $this->check_in || ! $this->staff_id || empty($this->staff)) {
            return CheckinStatus::ABSENT;
        }

        $checkInTime = Carbon::parse($this->check_in);
        $lateThreshold = $this->staff->getDutyLateTime($this->date);
        $halfDayThreshold = $this->staff->getDutyHalfTime($this->date);

        if ($checkInTime->lessThan($lateThreshold)) {
            return CheckinStatus::IN_TIME;
        }

        if ($checkInTime->lessThan($halfDayThreshold)) {
            return CheckinStatus::LATE;
        }

        return CheckinStatus::HALF_DAY;
    }

    /**
     * Calculate the check-out status based on staff duty configuration.
     */
    public function calculateOutStatus(): CheckoutStatus
    {
        if (! $this->check_out || ! $this->staff_id || empty($this->staff)) {
            return CheckoutStatus::PENDING;
        }

        $checkOutTime = Carbon::parse($this->check_out);
        $expectedCheckOut = $this->staff->getDutyEndTime($this->date);

        return $checkOutTime->lessThan($expectedCheckOut->copy()->subMinutes(15))
            ? CheckoutStatus::EARLY
            : CheckoutStatus::IN_TIME;
    }

    private function calculateDutyHours(): float
    {
        if (! isset($this->check_in, $this->check_out)) {
            return 0;
        }

        if ($this->check_in >= $this->check_out) {
            return 0;
        }

        return round(Carbon::parse($this->check_in)->floatDiffInHours($this->check_out), 2);
    }

    /**
     * Calculate overtime hours if both start and end times are available.
     */
    private function calculateOvertimeHours(): float
    {
        if ($this->over_time_start && $this->over_time_end) {
            $overtimeStart = Carbon::parse($this->over_time_start);
            $overtimeEnd = Carbon::parse($this->over_time_end);

            if ($overtimeEnd->lessThanOrEqualTo($overtimeStart)) {
                return 0;
            }

            $diffMinutes = $overtimeStart->diffInMinutes($overtimeEnd);

            return round($diffMinutes / 60, 2);
        }

        return 0;
    }

    private function calculateLateHours(): float
    {
        if (empty($this->staff) || ! $this->check_in) {
            return 0;
        }

        $checkInTime = Carbon::parse($this->check_in);
        $lateThreshold = $this->staff->getDutyLateTime($this->date);

        if ($checkInTime->lessThanOrEqualTo($lateThreshold)) {
            return 0;
        }

        $diffMinutes = $lateThreshold->diffInMinutes($checkInTime);

        return round($diffMinutes / 60, 2);
    }

    /**
     * Calculate the status of the attendance log based on staff duty hours.
     */
    public function calculateStatus(): AttendanceLogStatus
    {
        if (empty($this->staff)) {
            return AttendanceLogStatus::UNKNOWN;
        }

        $dayOfWeek = strtolower(Carbon::parse($this->date)->format('D'));
        if ($this->staff->getWeekendDay($this->date) === $dayOfWeek) {
            return AttendanceLogStatus::WEEKEND;
        }

        if ($this->staff->isOnLeaveForDate($this->date)) {
            return AttendanceLogStatus::ON_LEAVE;
        }

        if (! $this->check_in) {
            return AttendanceLogStatus::ABSENT;
        }

        return AttendanceLogStatus::PRESENT;
    }

    public function calculateFields(self $model): void
    {
        $model->duty_hours = $model->calculateDutyHours();
        $model->in_status = $model->calculateInStatus();
        $model->out_status = $model->calculateOutStatus();
        $model->status = $model->calculateStatus();
    }

    protected static function booted(): void
    {
        static::saving([self::class, 'calculateFields']);
    }
}
