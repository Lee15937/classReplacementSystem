<?php
/**
 * Cryptographic Internal API Bearer Token Utility (HMAC-SHA256)
 *
 * Security Defense (Threat 1: Unauthorized Administrative Tampering / IDOR):
 * Signs inter-module Bearer tokens with HMAC-SHA256, embedding the caller's role
 * and expiry timestamp so unauthorized actors cannot forge or escalate API calls.
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace App\Support;

class InternalApiToken
{
    private const TOKEN_TTL_SECONDS = 3600;

    /**
     * Generate a signed Bearer token for inter-module HTTP requests.
     */
    public static function generate(string $role = 'admin', string $userId = 'SYSTEM'): string
    {
        $timestamp = time();
        $payload = "internal|{$role}|{$userId}|{$timestamp}";
        $signature = hash_hmac('sha256', $payload, self::secret());

        return base64_encode("{$payload}|{$signature}");
    }

    /**
     * Verify token integrity (HMAC timing-safe comparison) and expiration.
     *
     * @return array{role: string, userId: string, timestamp: int}|null
     */
    public static function verify(string $token): ?array
    {
        $decoded = base64_decode($token, true);
        if ($decoded === false) {
            return null;
        }

        $parts = explode('|', $decoded);
        if (count($parts) !== 5) {
            return null;
        }

        [$type, $role, $userId, $timestamp, $signature] = $parts;

        if ($type !== 'internal' || !ctype_digit($timestamp)) {
            return null;
        }

        $age = time() - (int) $timestamp;
        if ($age < -60 || $age > self::TOKEN_TTL_SECONDS) {
            return null;
        }

        $expected = hash_hmac('sha256', "{$type}|{$role}|{$userId}|{$timestamp}", self::secret());
        if (!hash_equals($expected, $signature)) {
            return null;
        }

        return [
            'role' => $role,
            'userId' => $userId,
            'timestamp' => (int) $timestamp,
        ];
    }

    private static function secret(): string
    {
        return (string) config('services.internal_api.secret', config('app.key'));
    }
}
