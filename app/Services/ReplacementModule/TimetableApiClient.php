<?php

/**
 * Module 3 timetable API client for replacement request verification.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

namespace App\Services\ReplacementModule;

use App\Support\IfaResponse;
use App\Support\InternalApiToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TimetableApiClient
{
    public function getTimetableById(string $timetableId): array
    {
        $user = Auth::user();
        $token = InternalApiToken::generate(
            $user?->role ?? 'admin',
            $user?->userId ?? 'SYSTEM'
        );
        $endpoint = rtrim((string) config('services.internal_api.base_url', 'http://127.0.0.1:8001/api'), '/')
            .'/timetables/'.urlencode($timetableId);
        $meta = IfaResponse::requestMeta();

        $response = Http::withToken($token)
            ->withHeaders([
                'Accept' => 'application/json',
                'X-Internal-Request' => 'true',
                'X-Request-ID' => $meta['requestID'],
            ])
            ->timeout((int) config('services.internal_api.timeout', 5))
            ->get($endpoint, $meta)
            ->throw();

        $body = $response->json();
        if (! is_array($body)
            || ($body['status'] ?? null) !== IfaResponse::STATUS_SUCCESS
            || ! is_array($body['data'] ?? null)) {
            throw new RuntimeException(
                is_array($body) ? (string) ($body['message'] ?? 'Module 3 returned an invalid timetable response.') : 'Module 3 returned an invalid timetable response.'
            );
        }

        return $body['data'];
    }
}
