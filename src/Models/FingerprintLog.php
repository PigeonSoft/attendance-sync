<?php

namespace PigeonSoft\AttendanceSync\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PigeonSoft\AttendanceSync\Services\AttendanceService;

class FingerprintLog extends Model
{
    protected $fillable = [
        'uid',
        'staff_id',
        'state',
        'timestamp',
        'type',
        'device_sn',
        'device_name',
    ];

    protected $casts = [
        'timestamp' => 'datetime',
    ];

    protected $perPage = 8;

    public function getTable()
    {
        return config('attendance-sync.tables.fingerprint_logs', 'fingerprint_logs');
    }

    /**
     * The fingerprint log's staff_id holds the device/employee id, which maps
     * to the configured fingerprint key on the staff model.
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(
            config('attendance-sync.staff_model'),
            'staff_id',
            config('attendance-sync.fingerprint_key', 'fingerprint_id')
        );
    }

    protected static function booted(): void
    {
        static::created(function (FingerprintLog $log) {
            app(AttendanceService::class)->updateFromFingerPrintLog($log);
        });
    }
}
