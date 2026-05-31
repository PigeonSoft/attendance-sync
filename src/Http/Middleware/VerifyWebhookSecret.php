<?php

namespace PigeonSoft\AttendanceSync\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWebhookSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('attendance-sync.webhook.secret');

        // No secret configured -> the check is disabled.
        if (empty($secret)) {
            return $next($request);
        }

        $header = config('attendance-sync.webhook.header', 'X-Webhook-Secret');

        if (! hash_equals($secret, (string) $request->header($header))) {
            abort(401, 'Invalid webhook secret.');
        }

        return $next($request);
    }
}
