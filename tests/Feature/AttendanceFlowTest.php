<?php

use Illuminate\Support\Facades\Http;
use PigeonSoft\AttendanceSync\Enums\AttendanceLogStatus;
use PigeonSoft\AttendanceSync\Enums\CheckinStatus;
use PigeonSoft\AttendanceSync\Facades\AttendanceHub;
use PigeonSoft\AttendanceSync\Models\AttendanceLog;
use PigeonSoft\AttendanceSync\Models\FingerprintLog;
use PigeonSoft\AttendanceSync\Services\FingerprintLogService;
use PigeonSoft\AttendanceSync\Tests\Fixtures\Staff;

it('creates an attendance log with a check-in when a fingerprint punch arrives', function () {
    $staff = Staff::create([
        'name' => 'Alice',
        'fingerprint_id' => 1001,
        'duty_late_time' => '09:30',
        'duty_half_time' => '12:00',
        'duty_end_time' => '17:00',
    ]);

    FingerprintLog::create([
        'uid' => 1,
        'staff_id' => 1001, // device/fingerprint id
        'state' => 0,
        'timestamp' => '2026-05-31 09:05:00',
        'type' => 'Check In',
    ]);

    $log = AttendanceLog::where('staff_id', $staff->id)->where('date', '2026-05-31')->first();

    expect($log)->not->toBeNull()
        ->and($log->check_in->format('H:i'))->toBe('09:05')
        ->and($log->in_status)->toBe(CheckinStatus::IN_TIME)
        ->and($log->status)->toBe(AttendanceLogStatus::PRESENT);
});

it('marks a late check-in', function () {
    $staff = Staff::create(['name' => 'Bob', 'fingerprint_id' => 1002]);

    FingerprintLog::create([
        'uid' => 2,
        'staff_id' => 1002,
        'state' => 0,
        'timestamp' => '2026-05-31 09:45:00',
        'type' => 'Check In',
    ]);

    $log = AttendanceLog::where('staff_id', $staff->id)->first();

    expect($log->in_status)->toBe(CheckinStatus::LATE);
});

it('records check-out as a separate punch and does not overwrite check-in', function () {
    $staff = Staff::create(['name' => 'Cara', 'fingerprint_id' => 1003]);

    FingerprintLog::create(['uid' => 3, 'staff_id' => 1003, 'state' => 0, 'timestamp' => '2026-05-31 09:00:00', 'type' => 'Check In']);
    FingerprintLog::create(['uid' => 4, 'staff_id' => 1003, 'state' => 1, 'timestamp' => '2026-05-31 17:30:00', 'type' => 'Check Out']);
    // duplicate check-in punch must be ignored
    FingerprintLog::create(['uid' => 5, 'staff_id' => 1003, 'state' => 0, 'timestamp' => '2026-05-31 10:00:00', 'type' => 'Check In']);

    $log = AttendanceLog::where('staff_id', $staff->id)->first();

    expect($log->check_in->format('H:i'))->toBe('09:00')
        ->and($log->check_out->format('H:i'))->toBe('17:30');
});

it('deduplicates fingerprint logs by uid', function () {
    Staff::create(['name' => 'Dan', 'fingerprint_id' => 1004]);

    $service = app(FingerprintLogService::class);
    $service->saveLog(['uid' => 99, 'employee_id' => 1004, 'state' => 0, 'timestamp' => '2026-05-31 09:00:00', 'type' => 'Check In']);
    $service->saveLog(['uid' => 99, 'employee_id' => 1004, 'state' => 0, 'timestamp' => '2026-05-31 09:00:00', 'type' => 'Check In']);

    expect(FingerprintLog::where('uid', 99)->count())->toBe(1);
});

it('pulls punches through the AttendanceHub driver', function () {
    config()->set('attendance-sync.drivers.attendance_hub.url', 'https://hub.test');
    config()->set('attendance-sync.drivers.attendance_hub.key', 'secret');

    Http::fake([
        'hub.test/*' => Http::response(['data' => [
            ['uid' => 7, 'employee_id' => 1005, 'state' => 0, 'timestamp' => '2026-05-31 09:00:00', 'type' => 'Check In', 'device_sn' => 'SN1', 'device_name' => 'Gate'],
        ]]),
    ]);

    Staff::create(['name' => 'Eve', 'fingerprint_id' => 1005]);

    app(FingerprintLogService::class)->syncLogs('2026-05-31');

    expect(FingerprintLog::where('uid', 7)->exists())->toBeTrue()
        ->and(AttendanceLog::whereNotNull('check_in')->count())->toBe(1);

    Http::assertSent(fn ($request) => $request->hasHeader('X-API-Key', 'secret'));
});

it('exposes the pull result via the facade', function () {
    config()->set('attendance-sync.drivers.attendance_hub.url', 'https://hub.test');

    Http::fake(['hub.test/*' => Http::response(['data' => []])]);

    expect(AttendanceHub::getAttendance())->toBe(['data' => []]);
});

it('walks every page of a paginated AttendanceHub response', function () {
    config()->set('attendance-sync.drivers.attendance_hub.url', 'https://hub.test');
    config()->set('attendance-sync.drivers.attendance_hub.key', 'secret');

    Http::fake([
        'hub.test/*page=1*' => Http::response([
            'data' => [['uid' => 1, 'employee_id' => 1001, 'timestamp' => '2026-05-31 09:00:00', 'type' => 'Check In']],
            'pagination' => ['current_page' => 1, 'last_page' => 2],
        ]),
        'hub.test/*page=2*' => Http::response([
            'data' => [['uid' => 2, 'employee_id' => 1001, 'timestamp' => '2026-05-30 09:00:00', 'type' => 'Check In']],
            'pagination' => ['current_page' => 2, 'last_page' => 2],
        ]),
    ]);

    $result = AttendanceHub::getAttendance('2026-05-30');

    expect(collect($result['data'])->pluck('uid')->all())->toBe([1, 2]);

    Http::assertSentCount(2);
});
