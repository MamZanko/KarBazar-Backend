<?php

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MaintenanceCheck
{
    public function handle(Request $request, Closure $next): Response
    {
        // Allow admins through always
        if ($request->user() && $request->user()->role === 'admin') {
            return $next($request);
        }

        try {
            // Use cached PlatformSetting instead of raw DB query every request
            if (PlatformSetting::getBool('maintenance_mode', false)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Platform is under maintenance. Please try again later.',
                ], 503);
            }
        } catch (\Exception $e) {
            // If platform_settings table doesn't exist yet, allow through
        }

        return $next($request);
    }
}
