<?php
/**
 * Interface Agreement (IFA) Standard Response & Request Metadata Helper
 *
 * Enforces the BMIT3173 IFA standard across all REST APIs:
 * - Mandatory Request Tracking: requestID and timeStamp (YYYY-MM-DD HH:MM:SS)
 * - Mandatory Response Envelope: status (S=Success, F=Fail, E=Error), requestID, timeStamp
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module (Shared API Standard)
 */

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class IfaResponse
{
    public const STATUS_SUCCESS = 'S';
    public const STATUS_FAIL = 'F';
    public const STATUS_ERROR = 'E';

    /**
     * Build standard IFA outgoing request parameters (requestID + timeStamp).
     */
    public static function requestMeta(array $extra = []): array
    {
        return array_merge([
            'requestID' => self::generateRequestId(),
            'timeStamp' => now()->format('Y-m-d H:i:s'),
        ], $extra);
    }

    /**
     * Extract requestID from incoming request (query, body, or header) or generate one.
     */
    public static function resolveRequestId(?Request $request = null): string
    {
        if ($request) {
            $id = $request->input('requestID')
                ?? $request->query('requestID')
                ?? $request->header('X-Request-ID');

            if (is_string($id) && trim($id) !== '') {
                return substr(trim($id), 0, 64);
            }
        }

        return self::generateRequestId();
    }

    public static function generateRequestId(): string
    {
        return 'REQ-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6));
    }

    /**
     * IFA Success response (status = "S").
     */
    public static function success(
        mixed $data = null,
        string $message = 'Request processed successfully.',
        ?Request $request = null,
        int $httpStatus = 200,
        ?int $count = null
    ): JsonResponse {
        $payload = [
            'status' => self::STATUS_SUCCESS,
            'requestID' => self::resolveRequestId($request),
            'timeStamp' => now()->format('Y-m-d H:i:s'),
            'message' => $message,
        ];

        if ($count !== null) {
            $payload['count'] = $count;
        } elseif (is_countable($data)) {
            $payload['count'] = count($data);
        }

        $payload['data'] = $data;

        return response()->json($payload, $httpStatus);
    }

    /**
     * IFA Fail response (status = "F") for client/business validation or not-found errors.
     */
    public static function fail(
        string $message = 'Request failed.',
        mixed $errors = null,
        ?Request $request = null,
        int $httpStatus = 400
    ): JsonResponse {
        $payload = [
            'status' => self::STATUS_FAIL,
            'requestID' => self::resolveRequestId($request),
            'timeStamp' => now()->format('Y-m-d H:i:s'),
            'message' => $message,
            'data' => null,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $httpStatus);
    }

    /**
     * IFA Error response (status = "E") for unexpected server-side errors.
     */
    public static function error(
        string $message = 'An internal server error occurred.',
        ?Request $request = null,
        int $httpStatus = 500
    ): JsonResponse {
        return response()->json([
            'status' => self::STATUS_ERROR,
            'requestID' => self::resolveRequestId($request),
            'timeStamp' => now()->format('Y-m-d H:i:s'),
            'message' => $message,
            'data' => null,
        ], $httpStatus);
    }
}
