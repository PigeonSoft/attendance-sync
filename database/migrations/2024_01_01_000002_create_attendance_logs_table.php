<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create($this->table(), function (Blueprint $table) {
            $table->id();
            $table->date('date');

            // References the host application's staff table. No DB-level
            // foreign key is enforced because the table name and key type are
            // project-specific.
            $table->unsignedBigInteger('staff_id')->nullable()->index();

            $table->foreignId('attendance_id')
                ->nullable()
                ->constrained($this->attendancesTable())
                ->cascadeOnDelete();

            $table->dateTime('check_in')->nullable();
            $table->dateTime('check_out')->nullable();
            $table->string('status')->nullable()->default('pending');
            $table->string('in_status')->nullable();
            $table->string('out_status')->nullable();
            $table->dateTime('over_time_start')->nullable();
            $table->dateTime('over_time_end')->nullable();
            $table->decimal('over_time_hours', 10, 2)->default(0);
            $table->decimal('late_hours', 10, 2)->default(0);
            $table->decimal('duty_hours', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['staff_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists($this->table());
    }

    private function table(): string
    {
        return config('attendance-sync.tables.attendance_logs', 'attendance_logs');
    }

    private function attendancesTable(): string
    {
        return config('attendance-sync.tables.attendances', 'attendances');
    }
};
