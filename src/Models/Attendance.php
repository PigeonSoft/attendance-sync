<?php

namespace PigeonSoft\AttendanceSync\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    protected $fillable = [
        'date',
    ];

    public function getTable()
    {
        return config('attendance-sync.tables.attendances', 'attendances');
    }

    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class, 'attendance_id');
    }
}
