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
            $table->unsignedBigInteger('uid')->index();
            $table->unsignedBigInteger('staff_id');
            $table->unsignedTinyInteger('state')->default(0);
            $table->dateTime('timestamp');
            $table->string('type')->default('unknown');
            $table->string('device_sn', 50)->nullable();
            $table->string('device_name', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists($this->table());
    }

    private function table(): string
    {
        return config('attendance-sync.tables.fingerprint_logs', 'fingerprint_logs');
    }
};
