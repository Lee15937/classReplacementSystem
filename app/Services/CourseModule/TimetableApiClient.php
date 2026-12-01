<?php
/**
 * Cross-Module REST API Consumer: TimetableApiClient
 *
 * Consumes Module 3 (Class Group & Timetable Scheduling - Choi Kah Wai)
 * REST APIs hosted on Port 8001 using HMAC-SHA256 signed Bearer tokens and
 * BMIT3173 Interface Agreement (IFA) metadata (requestID + timeStamp).
 *
 * Addresses Practical Tutor Review Point #2:
 * Demonstrates genuine cross-module web-service consumption from another team member's module.
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace App\Services\CourseModule;

use App\Support\IfaResponse;
use App\Support\InternalApiToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TimetableApiClient
{
    private string $baseUrl;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.internal_api.base_url', 'http://127.0.0.1:8001/api'), '/');
        $this->timeout = (int) config('services.internal_api.timeout', 5);
    }

    /**
     * Consume Module 3 API: GET /api/timetables/course-subject-counts
     * Returns scheduled timetable slot counts indexed by courseSubjectId.
     *
     * @return array{available: bool, status: string, requestID: string, timeStamp: string, message: string, data: array<string, mixed>, endpoint: string}
     */
    public function getTimetableCountsByCourseSubject(): array
    {
        $endpoint = "{$this->baseUrl}/timetables/course-subject-counts";

        return $this->sendGet($endpoint, []);
    }

    /**
     * Consume Module 3 API: GET /api/timetables/byCourseSubject/{courseSubjectId}
     * Returns scheduled lecture/tutorial/practical sessions for a CourseSubject mapping.
     *
     * @return array{available: bool, status: string, requestID: string, timeStamp: string, message: string, data: array<int, mixed>, endpoint: string}
     */
    public function getTimetablesByCourseSubject(string $courseSubjectId): array
    {
        $endpoint = "{$this->baseUrl}/timetables/byCourseSubject/" . urlencode($courseSubjectId);

        return $this->sendGet($endpoint, []);
    }

    /**
     * Send an authenticated IFA GET request to Module 3 on Port 8001 with fail-safe degradation.
     */
    private function sendGet(string $endpoint, mixed $defaultData): array
    {
        $meta = IfaResponse::requestMeta();
        $user = Auth::user();
        $token = InternalApiToken::generate(
            $user?->role ?? 'admin',
            $user?->userId ?? 'SYSTEM'
        );

        try {
            $response = Http::withToken($token)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-Internal-Request' => 'true',
                    'X-Request-ID' => $meta['requestID'],
                ])
                ->timeout($this->timeout)
                ->get($endpoint, $meta);

            if ($response->successful()) {
                $body = $response->json();

                return [
                    'available' => ($body['status'] ?? null) === IfaResponse::STATUS_SUCCESS,
                    'status' => $body['status'] ?? IfaResponse::STATUS_ERROR,
                    'requestID' => $body['requestID'] ?? $meta['requestID'],
                    'timeStamp' => $body['timeStamp'] ?? $meta['timeStamp'],
                    'message' => $body['message'] ?? 'Module 3 API responded.',
                    'data' => $body['data'] ?? $defaultData,
                    'endpoint' => $endpoint,
                ];
            }

            return [
                'available' => false,
                'status' => IfaResponse::STATUS_FAIL,
                'requestID' => $meta['requestID'],
                'timeStamp' => $meta['timeStamp'],
                'message' => 'Module 3 API returned HTTP ' . $response->status() . '.',
                'data' => $defaultData,
                'endpoint' => $endpoint,
            ];
        } catch (Throwable $e) {
            Log::warning('TimetableApiClient failed contacting Module 3 API.', [
                'endpoint' => $endpoint,
                'requestID' => $meta['requestID'],
                'error' => $e->getMessage(),
            ]);

            return [
                'available' => false,
                'status' => IfaResponse::STATUS_ERROR,
                'requestID' => $meta['requestID'],
                'timeStamp' => $meta['timeStamp'],
                'message' => 'Module 3 API (Port 8001) is currently unreachable. Start API server on port 8001 for live timetable data.',
                'data' => $defaultData,
                'endpoint' => $endpoint,
            ];
        }
    }
}
