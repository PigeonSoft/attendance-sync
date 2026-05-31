<?php

use PigeonSoft\AttendanceSync\Services\Drivers\AttendanceHubDriver;

return [

    /*
    |--------------------------------------------------------------------------
    | Staff / User model
    |--------------------------------------------------------------------------
    |
    | The Eloquent model in the host application that represents the people
    | being tracked. It MUST implement
    | PigeonSoft\AttendanceSync\Contracts\AttendanceStaff — the easiest way is
    | to add the PigeonSoft\AttendanceSync\Concerns\HasAttendanceLogs trait to
    | it. attendance_logs.staff_id references this model's primary key.
    |
    */
    'staff_model' => env('ATTENDANCE_STAFF_MODEL', 'App\\Models\\Staff'),

    /*
    |--------------------------------------------------------------------------
    | Fingerprint key
    |--------------------------------------------------------------------------
    |
    | The column on the staff table that stores the id reported by the
    | fingerprint / attendance device (the "employee id"). Incoming device
    | punches are matched against this column. Falls back to the primary key
    | when the value is empty.
    |
    */
    'fingerprint_key' => env('ATTENDANCE_FINGERPRINT_KEY', 'fingerprint_id'),

    /*
    |--------------------------------------------------------------------------
    | Database table names
    |--------------------------------------------------------------------------
    */
    'tables' => [
        'attendances' => 'attendances',
        'attendance_logs' => 'attendance_logs',
        'fingerprint_logs' => 'fingerprint_logs',
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | The package can register its HTTP endpoints for you. Disable this and
    | register them yourself if you need full control. Toggle individual
    | endpoints below.
    |
    */
    'routes' => [
        'enabled' => env('ATTENDANCE_ROUTES_ENABLED', true),
        'prefix' => env('ATTENDANCE_ROUTES_PREFIX', 'api'),
        'middleware' => ['api'],

        'endpoints' => [
            'webhook' => true,            // POST {prefix}/webhook/attendance
            'fingerprint_log' => true,    // POST {prefix}/fingerprint-log
            'attendance' => true,         // POST {prefix}/attendance
            'attendance_multiple' => true, // POST {prefix}/attendance/multiple
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook security
    |--------------------------------------------------------------------------
    |
    | When a secret is set the webhook endpoint requires a matching value in
    | the configured header. Leave the secret null to disable the check (e.g.
    | when you protect the route with your own middleware).
    |
    */
    'webhook' => [
        'secret' => env('ATTENDANCE_WEBHOOK_SECRET'),
        'header' => env('ATTENDANCE_WEBHOOK_HEADER', 'X-Webhook-Secret'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue connection
    |--------------------------------------------------------------------------
    |
    | The queue connection used to process incoming punches. Null uses the
    | application default. Set to 'sync' to process inline.
    |
    */
    'queue' => env('ATTENDANCE_QUEUE'),

    /*
    |--------------------------------------------------------------------------
    | Default duty schedule
    |--------------------------------------------------------------------------
    |
    | Fallback duty times used when a staff record does not define its own
    | (via the duty_start_time / duty_late_time / duty_half_time /
    | duty_end_time columns). Used to derive late / half-day / early statuses.
    |
    */
    'duty' => [
        'start' => env('ATTENDANCE_DUTY_START', '09:00'),
        'late' => env('ATTENDANCE_DUTY_LATE', '09:30'),
        'half' => env('ATTENDANCE_DUTY_HALF', '12:00'),
        'end' => env('ATTENDANCE_DUTY_END', '17:00'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Punch type mapping
    |--------------------------------------------------------------------------
    |
    | Maps the "type" reported by the device to the attendance_logs column it
    | should populate. Anything not listed here is ignored.
    |
    */
    'punch_types' => [
        'Check In' => 'check_in',
        'Check Out' => 'check_out',
        'Overtime In' => 'over_time_start',
        'Overtime Out' => 'over_time_end',
    ],

    /*
    |--------------------------------------------------------------------------
    | After-midnight checkout window
    |--------------------------------------------------------------------------
    |
    | A check-out / overtime-out punch earlier than this time is treated as
    | belonging to the previous day's shift.
    |
    */
    'after_midnight_checkout_before' => env('ATTENDANCE_AFTER_MIDNIGHT_BEFORE', '06:00'),

    /*
    |--------------------------------------------------------------------------
    | Pull drivers
    |--------------------------------------------------------------------------
    |
    | Drivers used by `php artisan attendance:sync` and the AttendanceHub
    | facade to pull punches from a remote service. Add your own driver by
    | implementing PigeonSoft\AttendanceSync\Contracts\AttendanceDriver.
    |
    */
    'default' => env('ATTENDANCE_DRIVER', 'attendance_hub'),

    'drivers' => [
        'attendance_hub' => [
            'driver' => AttendanceHubDriver::class,
            'url' => env('ATTENDANCE_HUB_URL'),
            'key' => env('ATTENDANCE_HUB_KEY'),
            'endpoint' => env('ATTENDANCE_HUB_ENDPOINT', '/api/v1/attendance'),
        ],
    ],
];
