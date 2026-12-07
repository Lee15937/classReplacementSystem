<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace App\Services\UserModule;

use App\Support\IfaResponse;
use App\Support\InternalApiToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Throwable;

class StudentAppealClient
{
    public function forCurrentStudent(): array
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'student', 403);
        $meta = IfaResponse::requestMeta();
        try {
            $base = rtrim(config('services.internal_api.base_url', 'http://127.0.0.1:8001/api'), '/');
            $response = Http::acceptJson()
                ->withToken(InternalApiToken::generate('student', $user->userId))
                ->withHeaders(['X-Request-ID' => $meta['requestID'], 'X-Internal-Request' => 'true'])
                ->connectTimeout(3)->timeout((int) config('services.internal_api.timeout', 5))
                ->get($base . '/appeals/byStudent/' . rawurlencode($user->userId), $meta);
            $body = $response->json();
            if (!$response->successful() || !is_array($body) || ($body['status'] ?? '') !== 'S'
                || !is_array($body['data'] ?? null) || !array_is_list($body['data'])
                || !is_string($body['requestID'] ?? null) || !is_string($body['timeStamp'] ?? null)) {
                return ['available' => false, 'appeals' => []];
            }
            foreach ($body['data'] as $appeal) {
                if (!is_array($appeal) || ($appeal['studentId'] ?? null) !== $user->userId
                    || !is_string($appeal['appealId'] ?? null)
                    || !in_array($appeal['status'] ?? null, ['pending', 'approved', 'rejected'], true)) {
                    return ['available' => false, 'appeals' => []];
                }
            }
            $appeals = collect($body['data'])->sortByDesc('created_at')->values()->all();
            return ['available' => true, 'appeals' => $appeals];
        } catch (Throwable $exception) {
            return ['available' => false, 'appeals' => []];
        }
    }
}
