<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckBanned
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->is_banned) {
            // Auto-unban if temporary ban has expired
            if ($user->ban_expires_at && $user->ban_expires_at->isPast()) {
                $user->update([
                    'is_banned' => false,
                    'ban_reason' => null,
                    'ban_expires_at' => null,
                ]);
                return $next($request);
            }

            // Still banned
            $message = 'Account suspended';
            if ($user->ban_reason) {
                $message .= ': ' . $user->ban_reason;
            }

            return response()->json([
                'success' => false,
                'message' => $message,
                'errors' => [
                    'ban_reason' => $user->ban_reason,
                    'ban_expires_at' => $user->ban_expires_at?->toISOString(),
                ],
            ], 403);
        }

        return $next($request);
    }
}
