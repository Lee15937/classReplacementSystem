<?php
/**
 * Middleware: ApiAuth (Signed Bearer Token Verification)
 *
 * Security Defense (Threat 1: Unauthorized Administrative Tampering / IDOR):
 * Protects all exposed REST API endpoints by requiring a valid HMAC-SHA256 signed
 * Bearer token (or authenticated Laravel Sanctum token) and rejecting tampered/expired tokens.
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace App\Http\Middleware;

use App\Support\IfaResponse;
use App\Support\InternalApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ApiAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = $request->header('Authorization', '');

        if (str_starts_with($authHeader, 'Bearer ')) {
            $token = trim(substr($authHeader, 7));

            // 1. Verify HMAC-signed inter-module token
            $claims = InternalApiToken::verify($token);
            if ($claims !== null) {
                $request->attributes->set('api_role', $claims['role']);
                $request->attributes->set('api_user_id', $claims['userId']);
                return $next($request);
            }
        }

        // 2. Fallback: allow authenticated Sanctum user if token was issued via Sanctum
        if ($request->user('sanctum')) {
            $user = $request->user('sanctum');
            $request->attributes->set('api_role', $user->role);
            $request->attributes->set('api_user_id', $user->userId);
            return $next($request);
        }

        Log::warning('ApiAuth rejected unauthorized API request', [
            'ip' => $request->ip(),
            'path' => $request->path(),
            'requestID' => IfaResponse::resolveRequestId($request),
        ]);

        return IfaResponse::fail(
            'Unauthenticated. Please provide a valid Bearer token.',
            null,
            $request,
            401
        );
    }
}
