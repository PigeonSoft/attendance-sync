<?php

namespace PigeonSoft\AttendanceSync\Concerns;

trait ArrayableEnum
{
    /**
     * Get all enum values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get all enum names as an array.
     */
    public static function names(): array
    {
        return array_column(self::cases(), 'name');
    }

    /**
     * Get a label for each enum case.
     */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::cases() as $case) {
            $labels[] = [
                'name' => $case->name,
                'value' => $case->value,
                'label' => $case->label(),
            ];
        }

        return $labels;
    }

    /**
     * Get all enum cases as a list of name/value/label rows.
     */
    public static function toArray(): array
    {
        return self::labels();
    }
}
