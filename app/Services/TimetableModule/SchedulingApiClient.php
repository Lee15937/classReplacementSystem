<?php

/**
 * Signed IFA REST client used by TimetableMediator to consult peer modules.
 *
 * @author Choi Kah Wai (25WMR09822) - Class Group & Timetable Scheduling Module
 */

namespace App\Services\TimetableModule;

use App\Support\IfaResponse;
use App\Support\InternalApiToken;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/** Signed IFA client used by the timetable mediator to consult peer modules. */
class SchedulingApiClient
{
    public function lecturers(): Collection
    {
        return collect($this->list('/users/lecturers', 'lecturerId'));
    }

    public function courses(): Collection
    {
        return collect($this->list('/courses', 'courseId'));
    }

    public function course(string $courseId): ?array
    {
        $result = $this->get('/courses/'.rawurlencode($courseId), 'courseId');
        return is_array($result) ? $result : null;
    }

    public function courseSubjects(?string $courseId = null): Collection
    {
        $path = $courseId === null ? '/courseSubject' : '/courseSubjects/byCourse/'.rawurlencode($courseId);
        return collect($this->list($path, 'courseSubjectId'));
    }

    public function courseSubject(string $courseSubjectId): ?array
    {
        $result = $this->get('/courseSubject/'.rawurlencode($courseSubjectId), 'courseSubjectId');
        return is_array($result) ? $result : null;
    }

    public function venues(): Collection
    {
        return collect($this->list('/venues', 'venueId'));
    }

    public function enrollmentsForGroup(string $classGroupId): Collection
    {
        return collect($this->list('/enrollments/byClassGroup/'.rawurlencode($classGroupId), 'classGroupId'));
    }

    private function list(string $path, string $errorField): array
    {
        $result = $this->get($path, $errorField);
        if (!is_array($result)) {
            return [];
        }

        return array_is_list($result) ? $result : [$result];
    }

    private function get(string $path, string $errorField): mixed
    {
        $baseUrl = rtrim((string) config('services.internal_api.base_url'), '/');
        $token = InternalApiToken::generate('admin', (string) (auth()->user()?->userId ?? 'SYSTEM'));

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->withHeaders(['X-Request-ID' => IfaResponse::generateRequestId()])
                ->timeout((int) config('services.internal_api.timeout', 5))
                ->get($baseUrl.'/'.ltrim($path, '/'), IfaResponse::requestMeta());
        } catch (ConnectionException|RequestException $exception) {
            throw ValidationException::withMessages([
                $errorField => 'A required academic module API could not be reached. Start the API server on port 8001 and try again.',
            ]);
        }

        if ($response->status() === 404) {
            return null;
        }

        $envelope = $response->json();
        if (!$response->successful() || !is_array($envelope) || ($envelope['status'] ?? null) !== IfaResponse::STATUS_SUCCESS) {
            throw ValidationException::withMessages([
                $errorField => 'A required academic module API rejected this lookup. Check the API configuration and try again.',
            ]);
        }

        return $envelope['data'] ?? null;
    }
}
