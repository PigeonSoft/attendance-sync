<?php

namespace PigeonSoft\AttendanceSync\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use PigeonSoft\AttendanceSync\AttendanceSyncServiceProvider;
use PigeonSoft\AttendanceSync\Tests\Fixtures\Staff;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->run();

        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->unsignedBigInteger('fingerprint_id')->nullable();
            $table->string('weekend')->nullable();
            $table->string('duty_start_time')->nullable();
            $table->string('duty_late_time')->nullable();
            $table->string('duty_half_time')->nullable();
            $table->string('duty_end_time')->nullable();
        });
    }

    protected function getPackageProviders($app): array
    {
        return [AttendanceSyncServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('attendance-sync.staff_model', Staff::class);
    }
}
