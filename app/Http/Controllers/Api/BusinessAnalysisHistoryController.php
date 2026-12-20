<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\AnalysisHistoryResponse;
use App\Models\BusinessAnalysisHistory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BusinessAnalysisHistoryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $number = static fn (string $field, mixed $value, \Closure $fail) => ! (is_int($value) || is_float($value)) || ! is_finite((float) $value) ? $fail('Nilai angka tidak valid.') : null;
        $groups = [
            'inputs' => ['area_m2' => 'gt:0', 'seed_count' => 'min:0|max:9007199254740991', 'seed_price' => 'min:0', 'operating_cost' => 'min:0'],
            'assumptions' => ['fcr' => 'min:0', 'survival_pct' => 'min:0|max:100', 'feed_price_per_kg' => 'min:0', 'sale_price_per_kg' => 'min:0', 'standard_density' => 'gt:0', 'weight_per_fish_kg' => 'in:0.1'],
            'results' => ['density' => 'min:0', 'harvest_kg' => 'min:0', 'feed_kg' => 'min:0', 'seed_cost' => 'min:0', 'feed_cost' => 'min:0', 'capital' => 'min:0', 'revenue' => 'min:0', 'profit' => null],
        ];
        $rules = [
            'request_id' => ['required', 'string', 'regex:/\A[a-f0-9]{32}\z/'],
            'calculated_at' => ['required', 'date_format:Y-m-d\TH:i:s.v\Z', 'after_or_equal:2000-01-01'],
            'snapshot' => ['required', 'array:commodity,inputs,assumptions,results'],
            'snapshot.commodity' => ['required', 'string', 'max:255'],
            'user_id' => ['missing'],
        ];
        foreach ($groups as $group => $fields) {
            $rules['snapshot.'.$group] = 'required|array:'.implode(',', array_keys($fields)).($group === 'results' ? ',density_status' : '');
            foreach ($fields as $field => $range) {
                $rules["snapshot.$group.$field"] = ['bail', 'required', $number, 'numeric', ...($range ? explode('|', $range) : [])];
            }
        }
        $rules['snapshot.inputs.seed_count'][] = 'integer';
        $rules['snapshot.results.density_status'] = 'required|in:ideal,dense,high_risk';
        $data = $request->validate($rules);
        $calculatedAt = CarbonImmutable::parse($data['calculated_at']);
        if ($calculatedAt->isAfter(now()->addMinutes(10))) {
            throw ValidationException::withMessages(['calculated_at' => 'Waktu perhitungan terlalu jauh di masa depan.']);
        }

        $history = BusinessAnalysisHistory::query()->createOrFirst([
            'user_id' => $request->user()->getKey(), 'request_id' => $data['request_id'],
        ], [
            'calculated_at' => $calculatedAt->setTimezone(config('app.timezone')),
            'snapshot' => $data['snapshot'],
        ]);

        // JSON engines can reorder object keys and normalize integral floats.
        if (! $history->wasRecentlyCreated && ! $this->sameSnapshot($history->snapshot, $data['snapshot'])) {
            throw ValidationException::withMessages(['request_id' => 'ID pengiriman sudah digunakan dengan isi perhitungan berbeda.']);
        }

        return AnalysisHistoryResponse::success($this->item($history, true), $history->wasRecentlyCreated ? 201 : 200);
    }

    private function sameSnapshot(array $stored, array $submitted): bool
    {
        if (count($stored) !== count($submitted)) {
            return false;
        }

        foreach ($submitted as $key => $value) {
            $saved = $stored[$key] ?? null;
            $matches = match (true) {
                is_array($value) => is_array($saved) && $this->sameSnapshot($saved, $value),
                is_int($value), is_float($value) => (is_int($saved) || is_float($saved)) && $saved == $value,
                default => $saved === $value,
            };
            if (! $matches) {
                return false;
            }
        }

        return true;
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['page' => 'sometimes|integer|min:1|max:100000']);
        $page = $this->owned($request)->orderByDesc('calculated_at')->orderByDesc('id')->simplePaginate(20);

        return AnalysisHistoryResponse::success($page->getCollection()->map(fn ($row) => $this->item($row))->all(), meta: ['has_more' => $page->hasMorePages()]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return AnalysisHistoryResponse::success($this->item($this->owned($request)->findOrFail($id), true));
    }

    private function owned(Request $request): Builder
    {
        return BusinessAnalysisHistory::query()->where('user_id', $request->user()->getKey());
    }

    private function item(BusinessAnalysisHistory $row, bool $detail = false): array
    {
        $summary = ['id' => $row->id, 'created_at' => $row->calculated_at->toISOString(), 'commodity' => $row->snapshot['commodity'],
            'profit' => $row->snapshot['results']['profit'], 'harvest_kg' => $row->snapshot['results']['harvest_kg']];

        return $detail ? $summary + ['snapshot' => $row->snapshot] : $summary;
    }
}
