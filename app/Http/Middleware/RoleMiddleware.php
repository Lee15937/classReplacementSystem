<?php
/**
 * Middleware: RoleMiddleware (Role-Based Access Control - RBAC)
 *
 * Security Defense (Threat 1: Unauthorized Administrative Tampering / IDOR):
 * Enforces strict RBAC for both Web session routes and Port 8001 REST API routes,
 * ensuring only authorized roles (e.g., role:admin) can access administrative operations.
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace App\Http\Middleware;

use App\Support\IfaResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     * Supports multiple allowed roles, e.g. middleware('role:admin,lecturer').
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowedRoles = array_map('strtolower', $roles);

        // API route RBAC enforcement (verifies cryptographically signed role from ApiAuth)
        if ($request->expectsJson() || $request->is('api/*')) {
            $apiRole = strtolower((string) ($request->attributes->get('api_role') ?? $request->user()?->role ?? ''));

            if ($apiRole !== '' && in_array($apiRole, $allowedRoles, true)) {
                return $next($request);
            }

            Log::warning('RoleMiddleware denied API access', [
                'ip' => $request->ip(),
                'path' => $request->path(),
                'requiredRoles' => $allowedRoles,
                'actualRole' => $apiRole ?: 'none',
            ]);

            return IfaResponse::fail(
                'Forbidden. Insufficient role privileges to access this resource.',
                null,
                $request,
                403
            );
        }

        // Web session RBAC enforcement
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login')->with('error', 'Please sign in to access this page.');
        }

        if (!in_array(strtolower((string) $user->role), $allowedRoles, true)) {
            Log::warning('RoleMiddleware denied Web access', [
                'userId' => $user->userId,
                'role' => $user->role,
                'path' => $request->path(),
                'requiredRoles' => $allowedRoles,
            ]);

            abort(403, 'You do not have permission to access this resource.');
        }

        return $next($request);
    }
}
