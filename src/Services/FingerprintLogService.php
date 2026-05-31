<?php

namespace PigeonSoft\AttendanceSync\Services;

use PigeonSoft\AttendanceSync\Models\FingerprintLog;

class FingerprintLogService
{
    /**
     * Pull logs from the configured driver and persist them.
     */
    public function syncLogs(?string $date = null): void
    {
        $logs = app(AttendanceManager::class)->getAttendance($date);

        if (! isset($logs['data']) || ! is_array($logs['data'])) {
            return;
        }

        collect($logs['data'])
            ->reverse()
            ->each(fn ($log) => $this->saveLog($log));
    }

    /**
     * Persist a single raw punch, skipping duplicates by uid.
     */
    public function saveLog(array $data): void
    {
        $uid = $data['uid'] ?? null;

        if ($uid !== null && FingerprintLog::where('uid', $uid)->exists()) {
            return;
        }

        FingerprintLog::create([
            'uid' => $uid,
            'staff_id' => $data['employee_id'] ?? $data['staff_id'] ?? $data['id'] ?? null,
            'state' => $data['state'] ?? 0,
            'timestamp' => $data['timestamp'] ?? null,
            'type' => $data['type'] ?? 'unknown',
            'device_sn' => $data['device_sn'] ?? null,
            'device_name' => $data['device_name'] ?? null,
        ]);
    }
}
