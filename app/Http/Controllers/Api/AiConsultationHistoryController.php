<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\AnalysisHistoryResponse;
use App\Models\AiConsultation;
use App\Support\AiConsultationPhoto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AiConsultationHistoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['page' => 'sometimes|integer|min:1|max:100000']);
        $page = $this->owned($request)->latest('created_at')->latest('id')->simplePaginate(20,
            ['id', 'created_at', 'image_path', 'disease_detected', 'water_quality_status']);

        return AnalysisHistoryResponse::success($page->getCollection()->map(fn ($row) => $this->item($row))->all(), meta: ['has_more' => $page->hasMorePages()]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return AnalysisHistoryResponse::success($this->item($this->owned($request)->findOrFail($id), true));
    }

    public function photo(Request $request, string $id, AiConsultationPhoto $photos): JsonResponse
    {
        $request->validate(['thumbnail' => 'sometimes|boolean']);
        $row = $this->owned($request)->findOrFail($id);
        $photo = $photos->read($row->image_path, $request->boolean('thumbnail'));
        abort_unless($photo, 404);

        return AnalysisHistoryResponse::success($photo);
    }

    private function owned(Request $request): Builder
    {
        return AiConsultation::query()->where('user_id', $request->user()->getKey());
    }

    private function item(AiConsultation $row, bool $detail = false): array
    {
        $text = static fn (?string $value) => $detail || $value === null ? $value : Str::limit($value, 180);
        $result = [
            'id' => $row->id,
            'created_at' => $row->created_at?->toISOString(),
            'has_photo' => AiConsultationPhoto::supports($row->image_path),
            'disease_detected' => $text($row->disease_detected),
            'water_quality_status' => $text($row->water_quality_status),
        ];

        return $detail ? $result + ['solution' => $row->solution] : $result;
    }
}
