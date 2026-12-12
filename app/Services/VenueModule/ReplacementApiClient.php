<?php

/**
 * Module 5 replacement details API client.
 *
 * @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 */

namespace App\Services\VenueModule;

use App\Support\IfaResponse;
use App\Support\InternalApiToken;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ReplacementApiClient
{
    /**
     * @return array{
     *     replacementId: string,
     *     timetableId: string,
     *     requestedVenueId: ?string,
     *     replacementDate: string,
     *     startTime: string,
     *     endTime: string,
     *     headcount: int,
     *     status: string
     * }
     */
    public function getReplacement(string $replacementId): array
    {
        $token = InternalApiToken::generate('module4', 'SYSTEM');
        $endpoint = rtrim((string) config('services.internal_api.base_url', 'http://127.0.0.1:8001/api'), '/')
            .'/replacements/'.urlencode($replacementId);
        $meta = IfaResponse::requestMeta();

        $response = Http::withToken($token)
            ->withHeaders([
                'Accept' => 'application/json',
                'X-Internal-Request' => 'true',
                'X-Request-ID' => $meta['requestID'],
            ])
            ->timeout((int) config('services.internal_api.timeout', 5))
            ->get($endpoint, $meta);

        $body = $response->json();
        $data = is_array($body) ? ($body['data'] ?? null) : null;
        if (! $response->successful()
            || ! is_array($body)
            || ($body['status'] ?? null) !== IfaResponse::STATUS_SUCCESS
            || ! is_array($data)
            || ($data['replacementId'] ?? null) !== $replacementId
            || ! is_string($data['timetableId'] ?? null)
            || ! is_string($data['replacementDate'] ?? null)
            || ! is_string($data['startTime'] ?? null)
            || ! is_string($data['endTime'] ?? null)
            || ! is_numeric($data['headcount'] ?? null)
            || ! is_string($data['status'] ?? null)
            || (! is_string($data['requestedVenueId'] ?? null) && ($data['requestedVenueId'] ?? null) !== null)) {
            throw new RuntimeException(
                is_array($body)
                    ? (string) ($body['message'] ?? 'Module 5 returned invalid replacement details.')
                    : 'Module 5 returned an invalid replacement response.'
            );
        }

        return [
            'replacementId' => $data['replacementId'],
            'timetableId' => $data['timetableId'],
            'requestedVenueId' => $data['requestedVenueId'],
            'replacementDate' => $data['replacementDate'],
            'startTime' => $data['startTime'],
            'endTime' => $data['endTime'],
            'headcount' => (int) $data['headcount'],
            'status' => $data['status'],
        ];
    }
}
