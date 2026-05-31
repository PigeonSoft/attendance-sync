<?php

namespace PigeonSoft\AttendanceSync\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use PigeonSoft\AttendanceSync\Concerns\HasAttendanceLogs;
use PigeonSoft\AttendanceSync\Contracts\AttendanceStaff;

class Staff extends Model implements AttendanceStaff
{
    use HasAttendanceLogs;

    protected $table = 'staff';

    protected $guarded = [];

    public $timestamps = false;
}
