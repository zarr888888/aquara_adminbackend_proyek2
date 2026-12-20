<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LaporDarurat;
use App\Models\LaporDaruratReview;
use App\Models\LaporDaruratStatusEvent;
use App\Support\SosEvidence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class LaporDaruratController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Riwayat laporan darurat berhasil diambil',
            'data' => LaporDarurat::where('user_id', $request->user()->id)
                ->latest()->orderByDesc('id')->get(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, SosEvidence $storage): JsonResponse
    {
        $data = $request->validate([
            'jenis_sos' => ['required', 'string', Rule::in(array_keys(LaporDarurat::JENIS_SOS_OPTIONS))],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:2048'],
            'judul' => ['nullable', 'string', 'max:150'],
            'lokasi_manual' => ['nullable', 'string', 'max:500'],
            'latitude' => ['required_with:longitude', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['required_with:latitude', 'nullable', 'numeric', 'between:-180,180'],
        ]);

        $asset = [];
        if ($request->hasFile('foto')) {
            try {
                $asset = $storage->store($request->file('foto'));
            } catch (RuntimeException) {
                return response()->json([
                    'success' => false,
                    'message' => 'Foto gagal diunggah. Silakan kirim ulang laporan.',
                ], 503);
            }
        }

        try {
            $laporan = LaporDarurat::create([
                'user_id' => $request->user()->id,
                'jenis_sos' => $data['jenis_sos'],
                'deskripsi' => $data['deskripsi'],
                'foto' => null,
                'judul' => $data['judul'] ?? null,
                'lokasi_manual' => $data['lokasi_manual'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'photo_asset_id' => $asset['evidence_id'] ?? null,
                'photo_asset_format' => $asset['evidence_format'] ?? null,
                'status_laporan' => 'Pending',
                'admin_id' => null,
            ]);
        } catch (Throwable $exception) {
            if (isset($asset['evidence_id'])) {
                $storage->discard($asset['evidence_id']);
            }
            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => 'Laporan darurat berhasil dikirim',
            'data' => $laporan,
        ], 201)->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $laporan = LaporDarurat::where('user_id', $request->user()->id)->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Detail laporan darurat berhasil diambil',
            'data' => [
                ...$laporan->attributesToArray(),
                'has_private_photo' => $laporan->has_private_photo,
                'riwayat_status' => $laporan->statusEvents()->get()->map(fn (LaporDaruratStatusEvent $event) => [
                    'id' => $event->id,
                    'status_laporan' => $event->status_laporan,
                    'changed_at' => $event->changed_at->toISOString(),
                    'catatan' => $event->catatan,
                    'has_evidence' => $event->evidence_id !== null,
                ]),
                'ulasan' => $laporan->review ? $this->reviewData($laporan->review) : null,
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function review(Request $request, string $id): JsonResponse
    {
        $laporan = LaporDarurat::where('user_id', $request->user()->id)->findOrFail($id);
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'komentar' => ['nullable', 'string', 'max:2000']]);
        $review = DB::transaction(function () use ($laporan, $data) {
            $locked = LaporDarurat::query()->lockForUpdate()->findOrFail($laporan->id);
            if ($locked->status_laporan !== 'Selesai' || $locked->review()->exists()) {
                return null;
            }

            return $locked->review()->create($data);
        });

        return response()->json($review ? [
            'success' => true, 'data' => $this->reviewData($review),
        ] : [
            'success' => false, 'message' => 'Ulasan hanya dapat dikirim sekali setelah laporan selesai.',
        ], $review ? 201 : 409)->header('Cache-Control', 'private, no-store');
    }

    private function reviewData(LaporDaruratReview $review): array
    {
        return ['rating' => $review->rating, 'komentar' => $review->komentar, 'created_at' => $review->created_at->toISOString()];
    }

    public function evidence(Request $request, string $id, string $event, SosEvidence $storage): JsonResponse
    {
        $report = LaporDarurat::where('user_id', $request->user()->id)->findOrFail($id);
        [$bytes, $mime] = $this->readEvidence($report, $event, $storage);

        return $this->mobilePhotoResponse($bytes, $mime);
    }

    public function staffEvidence(string $id, string $event, SosEvidence $storage): Response
    {
        $report = LaporDarurat::findOrFail($id);
        Gate::authorize('view', $report);
        [$bytes, $mime] = $this->readEvidence($report, $event, $storage);

        return $this->staffPhotoResponse($bytes, $mime);
    }

    private function readEvidence(LaporDarurat $report, string $event, SosEvidence $storage): array
    {
        $change = $report->statusEvents()->whereNotNull('evidence_id')->findOrFail($event);

        return $this->readPrivatePhoto($storage, $change->evidence_id, $change->evidence_format);
    }

    public function photo(Request $request, string $id, SosEvidence $storage): JsonResponse
    {
        $report = LaporDarurat::where('user_id', $request->user()->id)->findOrFail($id);
        [$bytes, $mime] = $this->originalPhoto($report, $storage);

        return $this->mobilePhotoResponse($bytes, $mime);
    }

    public function staffPhoto(string $id, SosEvidence $storage): Response
    {
        $report = LaporDarurat::findOrFail($id);
        Gate::authorize('view', $report);
        [$bytes, $mime] = $this->originalPhoto($report, $storage);

        return $this->staffPhotoResponse($bytes, $mime);
    }

    private function mobilePhotoResponse(string $bytes, string $mime): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['mime' => $mime, 'base64' => base64_encode($bytes)]])
            ->header('Cache-Control', 'private, no-store');
    }

    private function staffPhotoResponse(string $bytes, string $mime): Response
    {
        return response($bytes, 200, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function originalPhoto(LaporDarurat $report, SosEvidence $storage): array
    {
        abort_unless($report->has_private_photo, 404);

        return $this->readPrivatePhoto($storage, $report->photo_asset_id, $report->photo_asset_format);
    }

    private function readPrivatePhoto(SosEvidence $storage, string $id, string $format): array
    {
        try {
            $bytes = $storage->read($id, $format);
        } catch (RuntimeException) {
            abort(503, 'Foto belum dapat dimuat.');
        }

        return [$bytes, $format === 'png' ? 'image/png' : 'image/jpeg'];
    }
}
