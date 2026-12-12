<?php

/**
 * Module 4 venue allocation API client.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

namespace App\Services\ReplacementModule;

use App\Support\IfaResponse;
use App\Support\InternalApiToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class VenueApiClient
{
    public function allocateReplacement(string $replacementId, string $venueId): array
    {
        $user = Auth::user();
        $token = InternalApiToken::generate(
            $user?->role ?? 'admin',
            $user?->userId ?? 'SYSTEM'
        );
        $endpoint = rtrim((string) config('services.internal_api.base_url', 'http://127.0.0.1:8001/api'), '/')
            .'/venues/allocate';
        $meta = IfaResponse::requestMeta();

        $response = Http::withToken($token)
            ->withHeaders([
                'Accept' => 'application/json',
                'X-Internal-Request' => 'true',
                'X-Request-ID' => $meta['requestID'],
            ])
            ->timeout((int) config('services.internal_api.timeout', 5))
            ->post($endpoint, array_merge($meta, [
                'replacementId' => $replacementId,
                'venueId' => $venueId,
            ]));

        $body = $response->json();
        if (! $response->successful()
            || ! is_array($body)
            || ($body['status'] ?? null) !== IfaResponse::STATUS_SUCCESS
            || ! is_array($body['data'] ?? null)
            || ($body['data']['replacementId'] ?? null) !== $replacementId
            || ($body['data']['venueId'] ?? null) !== $venueId
            || ($body['data']['status'] ?? null) !== 'locked') {
            throw new RuntimeException(
                is_array($body)
                    ? (string) ($body['message'] ?? 'Module 4 could not allocate the replacement venue.')
                    : 'Module 4 returned an invalid venue allocation response.'
            );
        }

        return $body['data'];
    }
}
