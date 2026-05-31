# Implementation Prompt — Integrate `pigeonsoft/attendance-sync`

> Paste everything below this line into Claude Code (or another coding agent) **inside the target Laravel project** you want to add attendance syncing to. Fill in the few `<…>` placeholders first.

---

You are integrating a private Laravel package, **`pigeonsoft/attendance-sync`**, into this Laravel project. Your job is to install it, wire it to this project's staff/employee model, configure it, run migrations, and verify the end-to-end flow works. Do **not** rewrite the package's internals — treat it as a dependency and only touch this project's code/config.

## What the package does

It collects fingerprint/biometric **device punches** and turns them into per-day, per-staff **attendance logs** with computed check-in / check-out / status fields. Punches arrive two ways, and both end up in the same pipeline:

```
POST /api/webhook/attendance   ─┐
php artisan attendance:sync    ─┤
                                ▼
        SyncFingerprintLogJob ──▶ FingerprintLogService::saveLog()  ──▶ fingerprint_logs (dedup by uid)
                                                                              │ (created event)
                                                                              ▼
                                              AttendanceService::updateFromFingerPrintLog()
                                                                              │
                                                                              ▼
                          attendance_logs  (check_in / check_out / overtime; status computed on save)
```

Tables it owns: `attendances`, `attendance_logs`, `fingerprint_logs`.
Models: `PigeonSoft\AttendanceSync\Models\{Attendance, AttendanceLog, FingerprintLog}`.

The package is **headless** — it ships no UI. This project keeps building its own frontend/reports on top of the `AttendanceLog` model.

## Placeholders to fill in before you start

- Staff/employee model class in this project: `<App\Models\Staff>`
- Column on that model holding the **device/fingerprint id**: `<fingerprint_id>` (the id the device reports for each person)
- The weekday-off column, if any (values like `mon`,`tue`…): `<weekend>`
- Remote attendance source (only if using pull instead of/in addition to webhook):
  - Base URL: `<https://hub.example.com>`
  - API key: `<key>`

## Step 1 — Install from the private repo

Add the VCS repository and require the package.

1. In this project's `composer.json`, add (merge into existing `repositories` if present):

   ```json
   "repositories": [
       { "type": "vcs", "url": "git@github.com:PigeonSoft/attendance-sync.git" }
   ]
   ```

2. Require it (this needs SSH access to the private GitHub repo; if composer can't auth, tell me and stop):

   ```bash
   composer require pigeonsoft/attendance-sync:dev-main
   ```

   The service provider and `AttendanceHub` facade auto-register via package discovery.

## Step 2 — Publish config and migrate

```bash
php artisan vendor:publish --tag=attendance-sync-config
php artisan migrate
```

If this project **already has** `attendances` / `attendance_logs` / `fingerprint_logs` tables (or you want different names), do **not** let the package create duplicates — instead set custom names in `config/attendance-sync.php` under `tables`, or skip the package migrations and map to existing tables. Check first with a quick look at `database/migrations` and the schema, and ask me if there's a collision.

## Step 3 — Wire up the staff model (required)

The engine needs each person's duty schedule, weekend, fingerprint id, and leave status from this project's staff model. Make `<App\Models\Staff>`:

1. implement `PigeonSoft\AttendanceSync\Contracts\AttendanceStaff`, and
2. use the `PigeonSoft\AttendanceSync\Concerns\HasAttendanceLogs` trait (it provides a full default implementation of the contract).

```php
use PigeonSoft\AttendanceSync\Concerns\HasAttendanceLogs;
use PigeonSoft\AttendanceSync\Contracts\AttendanceStaff;

class Staff extends Authenticatable implements AttendanceStaff
{
    use HasAttendanceLogs;
    // ...
}
```

If this model already defines an `attendanceLogs()` relation or any of the contract methods, reconcile rather than duplicate — the trait's versions can be overridden by keeping the model's own.

### What the trait expects (and how to override)

- **Duty times:** read from optional columns `duty_start_time`, `duty_late_time`, `duty_half_time`, `duty_end_time` (string like `09:30`); falls back to `config('attendance-sync.duty.*')` when absent. Add these columns if this project has per-staff schedules; otherwise just set sensible defaults in config.
- **Weekend:** read from a `weekend` column (lowercase `mon`..`sun`). If this project models weekends differently, override `getWeekendDay(?string $date): ?string`.
- **Fingerprint id:** read from the column named in `config('attendance-sync.fingerprint_key')` (default `fingerprint_id`), falling back to the primary key. Set that config value to `<fingerprint_id>`.
- **Leave:** defaults to "never on leave". If this project has leave management, override on the model:

  ```php
  public function isOnLeaveForDate(?string $date = null): bool
  {
      return $this->leaves()
          ->where('date', '<=', $date)
          ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $date))
          ->exists();
  }
  ```

- **Eligibility:** by default every staff row with a fingerprint id gets a daily log. To restrict (e.g. active only), override the scope:

  ```php
  public function scopeAttendanceEligible($query)
  {
      return $query->where('is_active', true)->whereNotNull('fingerprint_id');
  }
  ```

Inspect the existing `<App\Models\Staff>` and adapt the above to its real columns/relations before adding anything.

## Step 4 — Configure

Edit `config/attendance-sync.php` (and `.env`) for this project:

- `staff_model` → `<App\Models\Staff>` (or set `ATTENDANCE_STAFF_MODEL`)
- `fingerprint_key` → `<fingerprint_id>`
- `routes.prefix` / `routes.middleware` → match this project's API conventions
- `routes.endpoints` → enable only the endpoints you want exposed
- `punch_types` → confirm the device's `type` strings map correctly to `check_in` / `check_out` / `over_time_start` / `over_time_end`
- `duty.*` → default schedule used when staff rows don't define their own

`.env` keys you may set:

```dotenv
ATTENDANCE_STAFF_MODEL="App\Models\Staff"
ATTENDANCE_FINGERPRINT_KEY=fingerprint_id
ATTENDANCE_WEBHOOK_SECRET=         # set to require X-Webhook-Secret on the webhook
ATTENDANCE_QUEUE=                  # queue connection for processing punches (blank = default)
# Pull driver (only if pulling):
ATTENDANCE_HUB_URL=<https://hub.example.com>
ATTENDANCE_HUB_KEY=<key>
```

## Step 5 — Routes & security

The package auto-registers these under `routes.prefix` (default `api`), each toggleable in config:

| Method & path | Purpose |
| --- | --- |
| `POST /api/webhook/attendance` | Receive `{ "data": [ …punches ] }` and queue them. |
| `POST /api/fingerprint-log` | Store a single device punch. |
| `POST /api/attendance` | Upsert one staff's check-in/out for a date. |
| `POST /api/attendance/multiple` | Upsert many staff's check-in/out for a date. |

- The **webhook** is unauthenticated by default. For production, set `ATTENDANCE_WEBHOOK_SECRET` (the bundled middleware then enforces a matching `X-Webhook-Secret` header), **or** disable the package's webhook route and register your own behind this project's auth middleware.
- If this project already has an `api` middleware group with rate limiting / auth that shouldn't apply to the device webhook, set `routes.middleware` accordingly or register routes manually.

## Step 6 — Pull mode (optional)

If punches are pulled from a remote service rather than pushed via webhook:

```bash
php artisan attendance:sync                      # today, inline
php artisan attendance:sync --date=YYYY-MM-DD --queue
```

Schedule it in `routes/console.php` / the scheduler if it should run automatically, e.g. every few minutes:

```php
Schedule::command('attendance:sync')->everyFiveMinutes();
```

To add a non-default remote source, implement `PigeonSoft\AttendanceSync\Contracts\AttendanceDriver` and register it under `drivers` in the config.

## Step 7 — Verify

1. Seed/confirm at least one staff row has a fingerprint id matching a test punch.
2. Hit the webhook with a sample payload (adjust `employee_id` to a real fingerprint id and the `type` to your device's value):

   ```bash
   curl -X POST http://localhost:8000/api/webhook/attendance \
     -H "Content-Type: application/json" \
     -d '{"data":[{"uid":1,"employee_id":<FINGERPRINT_ID>,"state":0,"timestamp":"2026-05-31 09:05:00","type":"Check In"}]}'
   ```

3. Confirm a `fingerprint_logs` row was created and an `attendance_logs` row for that staff/date now has a `check_in` and a computed `status`. If you use a non-sync queue, run `php artisan queue:work` (or process the job) before checking.
4. Run this project's test suite to make sure nothing regressed: `php artisan test`.

## Guardrails

- Only modify **this project's** files: `composer.json`, `config/attendance-sync.php`, the staff model, `.env`/`.env.example`, route/scheduler files, and any glue/UI you add. Never edit files under `vendor/pigeonsoft/attendance-sync`.
- Before adding migrations or columns, **inspect what already exists** in this project and avoid duplicates/collisions; ask me when unsure.
- Do not commit secrets. Update `.env.example` with the new keys (no values).
- When done, give me a short summary: what you changed, the columns/config you set, how you secured the webhook, and the exact verification result.
