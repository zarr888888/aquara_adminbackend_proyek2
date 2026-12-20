<?php

namespace App\Http\Controllers\Api;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class NationalNewsController
{
    public function __invoke(): JsonResponse
    {
        $snapshot = DB::table('national_news_snapshots')->where('id', 1)->first();
        $last = $snapshot?->last_synced_at === null ? null : CarbonImmutable::parse($snapshot->last_synced_at, 'UTC');

        return response()->json([
            'success' => true,
            'data' => $last === null ? [] : json_decode($snapshot->items, true, flags: JSON_THROW_ON_ERROR),
            'meta' => [
                'last_synced_at' => $last?->toIso8601String(),
                'is_stale' => $last !== null && ((bool) $snapshot->last_attempt_failed
                    || $last->lte(now('UTC')->subMinutes(config('national_news.stale_after_minutes')))),
            ],
        ])->header('Cache-Control', 'no-store');
    }
}
