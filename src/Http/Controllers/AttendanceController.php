<?php

namespace PigeonSoft\AttendanceSync\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use PigeonSoft\AttendanceSync\Services\AttendanceService;

class AttendanceController
{
    public function __construct(
        private readonly AttendanceService $attendanceService
    ) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date' => 'required|date',
            'staff_id' => ['required', $this->staffExistsRule()],
            'check_in' => 'required|date_format:H:i',
            'check_out' => 'required|date_format:H:i',
        ]);

        $attendance = $this->attendanceService->initializeDailyAttendanceLogs($data['date']);

        $attendanceLog = $attendance->attendanceLogs()
            ->where('staff_id', $data['staff_id'])
            ->first();

        if (empty($attendanceLog)) {
            $attendance->attendanceLogs()->create([
                'staff_id' => $data['staff_id'],
                'date' => $data['date'],
                'check_in' => $data['check_in'],
                'check_out' => $data['check_out'],
            ]);
        } else {
            $attendanceLog->update([
                'check_in' => $data['check_in'],
                'check_out' => $data['check_out'],
            ]);
        }

        return response()->json(['message' => 'Attendance updated successfully']);
    }

    public function storeMultiple(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date' => 'required|date',
            'logs' => 'required|array',
            'logs.*.staff_id' => ['required', $this->staffExistsRule()],
            'logs.*.check_in' => 'required|date_format:H:i',
            'logs.*.check_out' => 'required|date_format:H:i',
        ]);

        $attendance = $this->attendanceService->initializeDailyAttendanceLogs($data['date']);

        $attendanceLogs = $attendance->attendanceLogs()->get();

        foreach ($data['logs'] as $log) {
            $attendanceLog = $attendanceLogs->where('staff_id', $log['staff_id'])->first();

            if (empty($attendanceLog)) {
                $attendance->attendanceLogs()->create([
                    'staff_id' => $log['staff_id'],
                    'date' => $data['date'],
                    'check_in' => $log['check_in'],
                    'check_out' => $log['check_out'],
                ]);
            } else {
                $attendanceLog->update([
                    'check_in' => $log['check_in'],
                    'check_out' => $log['check_out'],
                ]);
            }
        }

        return response()->json(['message' => 'Attendance updated successfully']);
    }

    private function staffExistsRule(): Exists
    {
        /** @var Model $staff */
        $staff = new (config('attendance-sync.staff_model'));

        return Rule::exists($staff->getTable(), $staff->getKeyName());
    }
}
