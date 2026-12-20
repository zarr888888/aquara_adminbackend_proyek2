<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;

final class AnalysisHistoryResponse
{
    public static function success(array $data, int $status = 200, array $meta = []): JsonResponse
    {
        $payload = ['success' => true, 'data' => $data];
        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status)->header('Cache-Control', 'private, no-store');
    }
}