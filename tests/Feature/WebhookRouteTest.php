<?php

use PigeonSoft\AttendanceSync\Models\AttendanceLog;
use PigeonSoft\AttendanceSync\Models\FingerprintLog;
use PigeonSoft\AttendanceSync\Tests\Fixtures\Staff;

it('accepts a webhook payload and processes the punches', function () {
    config()->set('queue.default', 'sync');

    Staff::create(['name' => 'Frank', 'fingerprint_id' => 2001]);

    $response = $this->postJson('/api/webhook/attendance', [
        'data' => [
            ['uid' => 11, 'employee_id' => 2001, 'state' => 0, 'timestamp' => '2026-05-31 09:00:00', 'type' => 'Check In'],
        ],
    ]);

    $response->assertOk()->assertJson(['message' => 'Webhook processed successfully']);

    expect(FingerprintLog::where('uid', 11)->exists())->toBeTrue()
        ->and(AttendanceLog::whereNotNull('check_in')->count())->toBe(1);
});

it('rejects a webhook with a missing secret when one is configured', function () {
    config()->set('attendance-sync.webhook.secret', 'top-secret');

    $this->postJson('/api/webhook/attendance', ['data' => []])
        ->assertStatus(401);

    $this->withHeaders(['X-Webhook-Secret' => 'top-secret'])
        ->postJson('/api/webhook/attendance', ['data' => []])
        ->assertOk();
});
