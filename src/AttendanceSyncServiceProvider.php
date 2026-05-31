<?php

namespace PigeonSoft\AttendanceSync;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use PigeonSoft\AttendanceSync\Console\SyncAttendanceCommand;
use PigeonSoft\AttendanceSync\Http\Controllers\AttendanceController;
use PigeonSoft\AttendanceSync\Http\Controllers\AttendanceWebhookController;
use PigeonSoft\AttendanceSync\Http\Controllers\FingerprintLogController;
use PigeonSoft\AttendanceSync\Http\Middleware\VerifyWebhookSecret;
use PigeonSoft\AttendanceSync\Services\AttendanceManager;

class AttendanceSyncServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/attendance-sync.php', 'attendance-sync');

        $this->app->singleton(AttendanceManager::class, fn () => new AttendanceManager);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->registerRoutes();

        if ($this->app->runningInConsole()) {
            $this->commands([SyncAttendanceCommand::class]);

            $this->publishes([
                __DIR__.'/../config/attendance-sync.php' => config_path('attendance-sync.php'),
            ], 'attendance-sync-config');

            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'attendance-sync-migrations');
        }
    }

    protected function registerRoutes(): void
    {
        if (! config('attendance-sync.routes.enabled', true)) {
            return;
        }

        $endpoints = config('attendance-sync.routes.endpoints', []);

        Route::group([
            'prefix' => config('attendance-sync.routes.prefix', 'api'),
            'middleware' => config('attendance-sync.routes.middleware', ['api']),
        ], function () use ($endpoints) {
            if ($endpoints['webhook'] ?? true) {
                Route::post('webhook/attendance', AttendanceWebhookController::class)
                    ->middleware(VerifyWebhookSecret::class)
                    ->name('attendance-sync.webhook');
            }

            if ($endpoints['fingerprint_log'] ?? true) {
                Route::post('fingerprint-log', [FingerprintLogController::class, 'store'])
                    ->name('attendance-sync.fingerprint-log');
            }

            if ($endpoints['attendance'] ?? true) {
                Route::post('attendance', [AttendanceController::class, 'store'])
                    ->name('attendance-sync.attendance.store');
            }

            if ($endpoints['attendance_multiple'] ?? true) {
                Route::post('attendance/multiple', [AttendanceController::class, 'storeMultiple'])
                    ->name('attendance-sync.attendance.store-multiple');
            }
        });
    }
}
