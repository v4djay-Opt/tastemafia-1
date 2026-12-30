<?php

namespace App\Http\Middleware;

use App\Services\VisitService;
use Closure;
use Illuminate\Http\Request;

class GuestDevice
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken() ?: $request->header('X-Device-Token') ?: $request->input('device_token') ?: $request->cookie('tm_device');
        $device = $token ? app(VisitService::class)->deviceByToken($token) : null;
        if (! $device) {
            return response()->json(['error' => 'guest-access-expired'], 403);
        }
        $request->attributes->set('visitDevice', $device);

        return $next($request);
    }
}
