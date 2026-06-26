<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSuspended
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && (bool) $user->is_suspended) {
            return response()->json([
                'error' => 'ACCOUNT_SUSPENDED',
                'message' => 'Your account has been suspended.',
            ], 403);
        }

        return $next($request);
    }
}

