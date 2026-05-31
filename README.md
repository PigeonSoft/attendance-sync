# pigeonsoft/attendance-sync

Plug-and-play attendance synchronisation for Laravel. It collects fingerprint /
device punches — via **webhook** or by **pulling** from a remote service — and
folds them into per-day, per-staff attendance logs with computed check-in /
check-out / status fields.

The collection logic (webhook → fingerprint log → attendance log) is identical
across projects; you bring your own staff model and your own frontend.

- **Laravel:** 11 & 12 · **PHP:** 8.2+
- **Models:** `Attendance`, `AttendanceLog`, `FingerprintLog`
- **Pull driver + `attendance:sync` command**, webhook receiver, and direct
  attendance / fingerprint endpoints.

## Installation

Since this is a private package, add the repository to the host project's
`composer.json`:

```json
{
    "repositories": [
        { "type": "vcs", "url": "git@github.com:PigeonSoft/attendance-sync.git" }
    ]
}
```

Then require it:

```bash
composer require pigeonsoft/attendance-sync
```

Publish the config (migrations are auto-loaded; publish them too if you want to
customise table names):

```bash
php artisan vendor:publish --tag=attendance-sync-config
php artisan vendor:publish --tag=attendance-sync-migrations   # optional
php artisan migrate
```

## Wiring up your staff model

The engine needs each project's staff/employee model to expose duty times,
weekend, fingerprint id and leave status. Implement the `AttendanceStaff`
contract — the bundled `HasAttendanceLogs` trait gives you a complete default
implementation:

```php
use PigeonSoft\AttendanceSync\Concerns\HasAttendanceLogs;
use PigeonSoft\AttendanceSync\Contracts\AttendanceStaff;

class Staff extends Authenticatable implements AttendanceStaff
{
    use HasAttendanceLogs;
}
```

Point the package at your model in `config/attendance-sync.php` (or via
`ATTENDANCE_STAFF_MODEL`):

```php
'staff_model' => App\Models\Staff::class,
'fingerprint_key' => 'fingerprint_id', // column linking device id -> staff
```

The trait reads duty times from optional `duty_start_time`, `duty_late_time`,
`duty_half_time`, `duty_end_time` columns and the weekday off from a `weekend`
column (`mon`..`sun`), falling back to the `duty.*` config defaults. Override
any contract method on your model to plug in custom logic — most commonly
`isOnLeaveForDate()` to hook into your leave management:

```php
public function isOnLeaveForDate(?string $date = null): bool
{
    return $this->leaves()
        ->where('date', '<=', $date)
        ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $date))
        ->exists();
}
```

By default every staff row with a fingerprint id is eligible for daily logs.
Override the `attendanceEligible` scope to narrow it (e.g. active only):

```php
public function scopeAttendanceEligible($query)
{
    return $query->where('is_active', true)->whereNotNull('fingerprint_id');
}
```

## Endpoints

All registered under the configured `routes.prefix` (default `api`) and
toggleable in config:

| Method & path | Purpose |
| --- | --- |
| `POST /webhook/attendance` | Receive `{ "data": [ ...punches ] }`, queue them. |
| `POST /fingerprint-log` | Store a single device punch. |
| `POST /attendance` | Upsert one staff's check-in/out for a date. |
| `POST /attendance/multiple` | Upsert many staff's check-in/out for a date. |

Secure the webhook by setting `ATTENDANCE_WEBHOOK_SECRET`; the bundled
middleware then requires a matching `X-Webhook-Secret` header.

## Pulling from a remote service

Configure the driver and pull on demand or on a schedule:

```dotenv
ATTENDANCE_HUB_URL=https://hub.example.com
ATTENDANCE_HUB_KEY=your-api-key
```

```bash
php artisan attendance:sync                 # today, inline
php artisan attendance:sync --date=2026-05-31 --queue
```

```php
use PigeonSoft\AttendanceSync\Facades\AttendanceHub;

$punches = AttendanceHub::getAttendance('2026-05-31');
```

Add your own source by implementing `Contracts\AttendanceDriver` and
registering it under `drivers` in the config.

## How it flows

```
webhook / attendance:sync
        │
        ▼
SyncFingerprintLogJob ── FingerprintLogService::saveLog() ──▶ FingerprintLog (dedup by uid)
                                                                     │ created event
                                                                     ▼
                                            AttendanceService::updateFromFingerPrintLog()
                                                                     │
                                                                     ▼
                                       AttendanceLog (check_in/out/overtime, status computed on save)
```

## Configuration reference

See `config/attendance-sync.php` for every option: staff model, table names,
route prefix/middleware/toggles, webhook secret, queue connection, duty
defaults, punch-type mapping, after-midnight checkout window, and pull drivers.
