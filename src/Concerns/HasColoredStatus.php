<?php

namespace PigeonSoft\AttendanceSync\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasColoredStatus
{
    protected function statusName(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->status?->label(),
        );
    }

    protected function statusColor(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->status?->color(),
        );
    }
}
