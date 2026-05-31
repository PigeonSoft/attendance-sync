<?php

namespace PigeonSoft\AttendanceSync\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PigeonSoft\AttendanceSync\Services\FingerprintLogService;

class SyncFingerprintLogJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /**
     * @param  array{data?: array<int, array<string, mixed>>}|null  $logData
     */
    public function __construct(
        private readonly ?array $logData = null,
        private readonly ?string $date = null,
    ) {
        $this->onConnection(config('attendance-sync.queue'));
    }

    public function handle(FingerprintLogService $service): void
    {
        DB::transaction(function () use ($service) {
            if ($this->logData && isset($this->logData['data']) && is_array($this->logData['data'])) {
                foreach ($this->logData['data'] as $data) {
                    $service->saveLog($data);
                }

                Log::info('Fingerprint logs saved successfully with provided data.');

                return;
            }

            $date = $this->date ?? now()->format('Y-m-d');
            $service->syncLogs($date);

            Log::info('Fingerprint logs synced successfully for date: '.$date);
        });
    }
}
