<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace App\Services\UserModule;

use App\Support\IfaResponse;
use App\Support\InternalApiToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class EnrollmentCatalogClient
{
    public function fetch(): array
    {
        return ['courses' => $this->get('courses'), 'groups' => $this->get('classGroups')];
    }

    private function get(string $resource): array
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'admin', 403);
        $meta = IfaResponse::requestMeta();
        $base = rtrim(config('services.internal_api.base_url', 'http://127.0.0.1:8001/api'), '/');
        $response = Http::acceptJson()
            ->withToken(InternalApiToken::generate($user->role, $user->userId))
            ->withHeaders(['X-Internal-Request' => 'true', 'X-Request-ID' => $meta['requestID']])
            ->connectTimeout(3)->timeout((int) config('services.internal_api.timeout', 5))
            ->get($base . '/' . $resource, $meta);
        $body = $response->json();
        if (!$response->successful() || !is_array($body) || ($body['status'] ?? '') !== 'S'
            || !is_array($body['data'] ?? null) || !array_is_list($body['data'])
            || !is_string($body['requestID'] ?? null) || !is_string($body['timeStamp'] ?? null)) {
            throw new RuntimeException('Enrollment reference data is unavailable.');
        }
        return $body['data'];
    }
}
