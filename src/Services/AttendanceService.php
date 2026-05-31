<?php

namespace PigeonSoft\AttendanceSync\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PigeonSoft\AttendanceSync\Contracts\AttendanceStaff;
use PigeonSoft\AttendanceSync\Enums\AttendanceLogStatus;
use PigeonSoft\AttendanceSync\Models\Attendance;
use PigeonSoft\AttendanceSync\Models\AttendanceLog;
use PigeonSoft\AttendanceSync\Models\FingerprintLog;

class AttendanceService
{
    /**
     * Replace a day's logs with the provided staff/date rows (skeleton rows).
     */
    public function store(array $data): void
    {
        DB::transaction(function () use ($data) {
            $attendance = $this->initializeDailyAttendanceLogs($data['date']);

            $attendance->attendanceLogs()->delete();

            $logs = [];

            foreach ($data['logs'] as $log) {
                if (empty($log['staff_id'])) {
                    continue;
                }

                $logs[] = [
                    'attendance_id' => $attendance->id,
                    'staff_id' => $log['staff_id'],
                    'date' => $data['date'],
                ];
            }

            AttendanceLog::upsert($logs, ['staff_id', 'date']);
        });
    }

    /**
     * Toggle a check-in / check-out for the given staff at "now".
     */
    public function check(AttendanceStaff $staff): void
    {
        $attendance = $this->initializeDailyAttendanceLogs(today()->format('Y-m-d'));

        $attendanceLog = AttendanceLog::firstOrNew([
            'date' => today()->format('Y-m-d'),
            'staff_id' => $staff->getAttendanceKey(),
        ], [
            'attendance_id' => $attendance->id,
        ]);

        if (empty($attendanceLog->check_in)) {
            $attendanceLog->check_in = now();
        } elseif (empty($attendanceLog->check_out)) {
            $attendanceLog->check_out = now();
        } else {
            return;
        }

        $attendanceLog->status = AttendanceLogStatus::PRESENT;

        $attendanceLog->save();
    }

    /**
     * Replace a day's logs with fully detailed rows (manual edit).
     */
    public function update(Attendance $attendance, array $validated): void
    {
        DB::transaction(function () use ($attendance, $validated) {
            $attendance->attendanceLogs()->delete();

            $logs = [];

            foreach ($validated['logs'] as $log) {
                if (empty($log['staff_id'])) {
                    continue;
                }

                $logs[] = [
                    'attendance_id' => $attendance->id,
                    'staff_id' => $log['staff_id'],
                    'date' => $attendance->date,
                    'check_in' => isset($log['check_in']) ? Carbon::parse($log['check_in']) : null,
                    'check_out' => isset($log['check_out']) ? Carbon::parse($log['check_out']) : null,
                    'late_hours' => $log['late_hours'] ?? 0,
                    'over_time_hours' => $log['over_time_hours'] ?? 0,
                    'over_time_start' => isset($log['over_time_start']) ? Carbon::parse($log['over_time_start']) : null,
                    'over_time_end' => isset($log['over_time_end']) ? Carbon::parse($log['over_time_end']) : null,
                ];
            }

            $attendance->attendanceLogs()->createMany($logs);
        });
    }

    /**
     * Map a device punch "type" to the attendance_logs column it fills.
     */
    public function determineAttendanceLogType(FingerprintLog $log): string
    {
        $map = config('attendance-sync.punch_types', []);

        return $map[$log->type] ?? 'unknown';
    }

    /**
     * Fold a single fingerprint punch into the relevant attendance log.
     */
    public function updateFromFingerPrintLog(FingerprintLog $fingerprintLog): void
    {
        $date = $fingerprintLog->timestamp->format('Y-m-d');
        $staff = $fingerprintLog->staff;

        if (empty($staff)) {
            Log::warning('Staff not found for fingerprint log', [
                'fingerprint_log_id' => $fingerprintLog->id,
                'staff_id' => $fingerprintLog->staff_id,
            ]);

            return;
        }

        $attendance = $this->initializeDailyAttendanceLogs($date);

        $log = [
            'staff_id' => $staff->getAttendanceKey(),
            'date' => $date,
        ];

        $attendanceLogType = $this->determineAttendanceLogType($fingerprintLog);

        if ($attendanceLogType === 'unknown') {
            Log::warning('Unknown attendance log type for fingerprint log', [
                'fingerprint_log_id' => $fingerprintLog->id,
                'type' => $fingerprintLog->type,
            ]);

            return;
        }

        $attendanceLog = $attendance->attendanceLogs()
            ->where('staff_id', $log['staff_id'])
            ->where('date', $log['date'])
            ->first();

        if (empty($attendanceLog)) {
            $attendanceLog = $attendance->attendanceLogs()->make($log);
        }

        $attendanceLog->fill($log);

        // A check-out / overtime-out before the morning window belongs to the
        // previous day's shift.
        $isCheckoutType = in_array($attendanceLogType, ['check_out', 'over_time_end'], true);
        $beforeWindow = config('attendance-sync.after_midnight_checkout_before', '06:00');
        $isBeforeMorning = $fingerprintLog->timestamp->format('H:i') < $beforeWindow;

        if ($isCheckoutType && $isBeforeMorning) {
            $previousDate = $fingerprintLog->timestamp->copy()->subDay()->format('Y-m-d');
            $attendance = Attendance::where('date', $previousDate)->first();

            if (empty($attendance)) {
                Log::warning('Attendance not found for previous day', [
                    'date' => $previousDate,
                ]);

                return;
            }

            $log['date'] = $previousDate;

            $attendanceLog = $attendance->attendanceLogs()->where('staff_id', $log['staff_id'])->first();
            if (empty($attendanceLog)) {
                $attendanceLog = $attendance->attendanceLogs()->make($log);
            }
            $attendanceLog->fill($log);
            $attendanceLog->{$attendanceLogType} = $fingerprintLog->timestamp;
            $attendanceLog->save();

            return;
        }

        // Don't overwrite an existing check-in.
        if ($attendanceLogType === 'check_in' && ! empty($attendanceLog->check_in)) {
            Log::warning('Check-in already exists for attendance log', [
                'fingerprint_log_id' => $fingerprintLog->id,
                'type' => $fingerprintLog->type,
            ]);

            return;
        }

        $attendanceLog->{$attendanceLogType} = $fingerprintLog->timestamp;
        $attendanceLog->save();
    }

    /**
     * Ensure the day's Attendance record exists and is seeded with one log per
     * eligible staff member.
     */
    public function initializeDailyAttendanceLogs(string $date): Attendance
    {
        $attendance = Attendance::firstOrCreate(['date' => $date], ['date' => $date]);

        if ($attendance->attendanceLogs()->count() > 0) {
            return $attendance;
        }

        $staffModel = config('attendance-sync.staff_model');

        $staffModel::query()
            ->attendanceEligible()
            ->chunk(100, function ($staffs) use ($attendance) {
                $logs = [];
                foreach ($staffs as $staff) {
                    $logs[] = [
                        'attendance_id' => $attendance->id,
                        'staff_id' => $staff->getAttendanceKey(),
                        'date' => $attendance->date,
                        'status' => AttendanceLogStatus::ABSENT->value,
                    ];
                }

                AttendanceLog::upsert($logs, ['staff_id', 'date']);
            });

        return $attendance;
    }

    /**
     * Auto-fill missing check-outs for a date using each staff's duty end time.
     *
     * @return array<string, mixed>
     */
    public function autoCheckoutForDate(string $date): array
    {
        $summary = [];

        DB::transaction(function () use ($date, &$summary) {
            $attendance = Attendance::whereDate('date', $date)->first();

            if (! $attendance) {
                throw new \InvalidArgumentException("No attendance record found for date: {$date}");
            }

            $logsToUpdate = AttendanceLog::where('attendance_id', $attendance->id)
                ->whereNotNull('check_in')
                ->whereNull('check_out')
                ->with('staff')
                ->get();

            $updatedCount = 0;
            $skippedCount = 0;
            $details = [];

            foreach ($logsToUpdate as $log) {
                if (! $log->staff) {
                    $skippedCount++;
                    $details[] = [
                        'staff_id' => $log->staff_id,
                        'status' => 'skipped',
                        'reason' => 'Staff record not found',
                    ];

                    continue;
                }

                $checkoutTime = $log->staff->getDutyEndTime($date);

                if ($checkoutTime->greaterThan($log->check_in)) {
                    $log->check_out = $checkoutTime->toDateTimeString();
                    $log->save();

                    $updatedCount++;
                    $details[] = [
                        'staff_id' => $log->staff_id,
                        'status' => 'updated',
                    ];
                } else {
                    $skippedCount++;
                    $details[] = [
                        'staff_id' => $log->staff_id,
                        'status' => 'skipped',
                        'reason' => 'Checkout time would be before or equal to check-in time',
                    ];
                }
            }

            $summary = [
                'date' => $date,
                'total_logs_processed' => $logsToUpdate->count(),
                'updated_count' => $updatedCount,
                'skipped_count' => $skippedCount,
                'details' => $details,
            ];
        });

        return $summary;
    }
}
