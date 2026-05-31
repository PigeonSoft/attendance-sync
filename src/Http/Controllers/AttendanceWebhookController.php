<?php

namespace PigeonSoft\AttendanceSync\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PigeonSoft\AttendanceSync\Jobs\SyncFingerprintLogJob;

class AttendanceWebhookController
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'data' => 'present|array',
        ]);

        SyncFingerprintLogJob::dispatch($data);

        return response()->json(['message' => 'Webhook processed successfully']);
    }
}
