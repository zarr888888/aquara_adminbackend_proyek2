<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\AnalysisHistoryResponse;
use App\Jobs\ProcessAiAnalysis;
use App\Models\AiAnalysisSubmission;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

class AiAnalysisSubmissionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $fields = $request->validate([
            'request_id' => 'required|uuid',
            'image' => 'required|image|mimes:jpeg,png,jpg|max:6144',
        ]);
        $key = strtolower($fields['request_id']);
        $image = $request->file('image');
        $bytes = file_get_contents($image->path());
        abort_unless(is_string($bytes) && $bytes !== '', 422);
        $hash = hash('sha256', $bytes);
        $user = $request->user()->getKey();

        // Lock the owner row so concurrent replays serialize even before a submission exists.
        $row = DB::transaction(function () use ($key, $hash, $bytes, $user) {
            User::query()->lockForUpdate()->findOrFail($user);
            $owned = AiAnalysisSubmission::query()->where('user_id', $user);
            if ($existing = (clone $owned)->where('request_id', $key)
                ->first(['request_id', 'image_hash', 'status', 'consultation_id', 'created_at'])) {
                abort_unless(hash_equals($existing->image_hash, $hash), 409, 'ID permintaan sudah dipakai untuk foto berbeda.');
                return $existing;
            }
            abort_if((clone $owned)->whereIn('status', ['queued', 'processing'])->count() >= 3,
                409, 'Tunggu analisis yang sedang diproses sebelum mengirim foto baru.');

            $row = AiAnalysisSubmission::create([
                'user_id' => $user,
                'request_id' => $key,
                'image_hash' => $hash,
                'image_payload' => $bytes,
                'status' => 'queued',
            ]);
            Queue::connection('fisho')->push(new ProcessAiAnalysis($row->id), '', 'fisho');

            return $row;
        });

        return AnalysisHistoryResponse::success($this->item($row), $row->wasRecentlyCreated ? 202 : 200);
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['page' => 'sometimes|integer|min:1|max:100000']);
        $page = AiAnalysisSubmission::query()->where('user_id', $request->user()->getKey())
            ->where(fn ($query) => $query->where('status', '!=', 'completed')->orWhereNotNull('consultation_id'))
            ->latest('id')->simplePaginate(20, ['request_id', 'status', 'consultation_id', 'created_at']);

        return AnalysisHistoryResponse::success($page->getCollection()->map($this->item(...))->all(), meta: ['has_more' => $page->hasMorePages()]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $row = AiAnalysisSubmission::query()->where('user_id', $request->user()->getKey())
            ->where('request_id', strtolower($id))->firstOrFail(['request_id', 'status', 'consultation_id', 'created_at']);

        return AnalysisHistoryResponse::success($this->item($row));
    }

    private function item(AiAnalysisSubmission $row): array
    {
        return [
            'request_id' => $row->request_id,
            'status' => $row->status === 'completed' && $row->consultation_id === null ? 'unavailable' : $row->status,
            'consultation_id' => $row->consultation_id,
            'created_at' => $row->created_at->toISOString(),
        ];
    }
}