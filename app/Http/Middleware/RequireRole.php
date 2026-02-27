<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RequireRole middleware
 *
 * Validates that the authenticated user has one of the specified roles.
 * Must be used AFTER auth:sanctum middleware.
 *
 * Usage in routes: ->middleware('role:admin') or ->middleware('role:admin,manager')
 */
class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !in_array($user->role, $roles, true)) {
            return response()->json([
                'success'    => false,
                'error_code' => 'FORBIDDEN',
                'message'    => 'Insufficient permissions.',
            ], 403);
        }

        return $next($request);
    }
}
