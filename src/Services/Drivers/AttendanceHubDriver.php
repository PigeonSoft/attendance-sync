<?php

namespace PigeonSoft\AttendanceSync\Services\Drivers;

use Illuminate\Support\Facades\Http;
use PigeonSoft\AttendanceSync\Contracts\AttendanceDriver;

class AttendanceHubDriver implements AttendanceDriver
{
    protected string $baseUrl;

    protected ?string $key;

    protected string $endpoint;

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(array $config = [])
    {
        $this->baseUrl = rtrim((string) ($config['url'] ?? ''), '/');
        $this->key = $config['key'] ?? null;
        $this->endpoint = $config['endpoint'] ?? '/api/v1/attendance';
    }

    public function getAttendance(?string $date = null): array
    {
        $url = $this->baseUrl.$this->endpoint;

        $request = Http::withHeaders([
            'X-API-Key' => $this->key,
        ])->acceptJson();

        $response = empty($date)
            ? $request->get($url)
            : $request->get($url, ['start_date' => $date]);

        return $response->json() ?? [];
    }
}
