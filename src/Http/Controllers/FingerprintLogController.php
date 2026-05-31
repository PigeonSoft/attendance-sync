<?php

namespace PigeonSoft\AttendanceSync\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PigeonSoft\AttendanceSync\Models\FingerprintLog;

class FingerprintLogController
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'uid' => 'required|integer',
            'id' => 'required|integer',
            'state' => 'required|integer',
            'timestamp' => 'required|date_format:Y-m-d H:i:s',
            'type' => 'required|integer',
        ]);

        $log = FingerprintLog::create([
            'uid' => $data['uid'],
            'staff_id' => $data['id'],
            'state' => $data['state'],
            'timestamp' => $data['timestamp'],
            'type' => $data['type'],
        ]);

        return response()->json(['message' => 'Fingerprint log stored', 'id' => $log->id], 201);
    }
}
