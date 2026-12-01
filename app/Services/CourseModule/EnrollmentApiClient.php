<?php
/**
 * Cross-Module REST API Consumer: EnrollmentApiClient
 *
 * Consumes Module 1 (User Identity & Course Enrollment - Edison Wong Ka Wang)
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

class EnrollmentApiClient
{
    private string $baseUrl;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.internal_api.base_url', 'http://127.0.0.1:8001/api'), '/');
        $this->timeout = (int) config('services.internal_api.timeout', 5);
    }

    /**
     * Consume Module 1 API: GET /api/enrollments/course-counts
     * Returns enrolled student counts grouped by courseId.
     *
     * @return array{available: bool, status: string, requestID: string, timeStamp: string, message: string, data: array<string, mixed>, endpoint: string}
     */
    public function getEnrollmentCountsByCourse(): array
    {
        $endpoint = "{$this->baseUrl}/enrollments/course-counts";

        return $this->sendGet($endpoint, []);
    }

    /**
     * Consume Module 1 API: GET /api/enrollments/byCourse/{courseId}
     * Returns enrolled students and their assigned ClassGroups (Review Point #1 & #2).
     *
     * @return array{available: bool, status: string, requestID: string, timeStamp: string, message: string, data: array<int, mixed>, endpoint: string}
     */
    public function getEnrollmentsByCourse(string $courseId): array
    {
        $endpoint = "{$this->baseUrl}/enrollments/byCourse/" . urlencode($courseId);

        return $this->sendGet($endpoint, []);
    }

    /**
     * Send an authenticated IFA GET request to Module 1 on Port 8001 with fail-safe degradation.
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
                    'message' => $body['message'] ?? 'Module 1 API responded.',
                    'data' => $body['data'] ?? $defaultData,
                    'endpoint' => $endpoint,
                ];
            }

            return [
                'available' => false,
                'status' => IfaResponse::STATUS_FAIL,
                'requestID' => $meta['requestID'],
                'timeStamp' => $meta['timeStamp'],
                'message' => 'Module 1 API returned HTTP ' . $response->status() . '.',
                'data' => $defaultData,
                'endpoint' => $endpoint,
            ];
        } catch (Throwable $e) {
            Log::warning('EnrollmentApiClient failed contacting Module 1 API.', [
                'endpoint' => $endpoint,
                'requestID' => $meta['requestID'],
                'error' => $e->getMessage(),
            ]);

            return [
                'available' => false,
                'status' => IfaResponse::STATUS_ERROR,
                'requestID' => $meta['requestID'],
                'timeStamp' => $meta['timeStamp'],
                'message' => 'Module 1 API (Port 8001) is currently unreachable. Start API server on port 8001 for live enrollment data.',
                'data' => $defaultData,
                'endpoint' => $endpoint,
            ];
        }
    }
}
