<?php

namespace PigeonSoft\AttendanceSync\Console;

use Illuminate\Console\Command;
use PigeonSoft\AttendanceSync\Jobs\SyncFingerprintLogJob;
use PigeonSoft\AttendanceSync\Services\FingerprintLogService;

class SyncAttendanceCommand extends Command
{
    protected $signature = 'attendance:sync
                            {--date= : The date (Y-m-d) to pull punches for; defaults to today}
                            {--queue : Dispatch the sync to the queue instead of running inline}';

    protected $description = 'Pull attendance punches from the configured driver and store them as logs.';

    public function handle(FingerprintLogService $service): int
    {
        $date = $this->option('date') ?: now()->format('Y-m-d');

        if ($this->option('queue')) {
            SyncFingerprintLogJob::dispatch(null, $date);
            $this->info("Attendance sync for {$date} dispatched to the queue.");

            return self::SUCCESS;
        }

        $this->info("Syncing attendance punches for {$date}...");
        $service->syncLogs($date);
        $this->info('Done.');

        return self::SUCCESS;
    }
}
