<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProfileProductResource;
use App\Models\Pasar;
use App\Support\InboxNotifications;
use App\Traits\UploadsToCloudinary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PasarController extends Controller
{
    use UploadsToCloudinary;

    private function locationRules(): array
    {
        return [
            'lokasi' => 'required_without:latitude|nullable|string|max:255',
            'latitude' => 'required_with:longitude|nullable|numeric|between:-90,90',
            'longitude' => 'required_with:latitude|nullable|numeric|between:-180,180',
        ];
    }

    private function saleLocation(array $data): array
    {
        if (isset($data['latitude'], $data['longitude'])) {
            return [
                'lokasi' => sprintf('%.6F, %.6F', $data['latitude'], $data['longitude']),
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
            ];
        }

        // Earlier APKs still send only the original text field.
        return ['lokasi' => $data['lokasi']];
    }

    public function index()
    {
        $pasars = Pasar::with('user:id,name,foto_profil')->latest()->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar Jualan Pasar Berhasil Diambil',
            'data' => ProfileProductResource::collection($pasars),
        ], 200);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_ikan' => 'required|string|max:255',
            'harga' => 'required|numeric|min:0|max:999999999',
            'deskripsi' => 'required|string|max:2000',
            'nomor_wa' => 'required|string|max:20',
            ...$this->locationRules(),
            'stok' => 'nullable|integer|min:0|max:999999999',
            'kategori' => ['nullable', 'string', Rule::in(array_keys(Pasar::KATEGORI_OPTIONS))],
            'tipe_penjualan' => ['nullable', 'string', Rule::in(array_keys(Pasar::TIPE_PENJUALAN_OPTIONS))],
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $this->uploadFotoToCloudinary($request->file('foto'), 'samudera/pasar-fotos');
        }

        $pasar = DB::transaction(function () use ($request, $data, $fotoPath) {
            $pasar = Pasar::create([
                'user_id' => $request->user()->id,
                'nama_ikan' => $request->nama_ikan,
                'harga' => $request->harga,
                'deskripsi' => $request->deskripsi,
                'nomor_wa' => $request->nomor_wa,
                ...$this->saleLocation($data),
                'foto' => $fotoPath,
                'stok' => $request->input('stok', 0),
                'kategori' => $request->input('kategori', 'tawar'),
                'tipe_penjualan' => $request->input('tipe_penjualan', 'eceran'),
            ]);
            InboxNotifications::publication($pasar);

            return $pasar;
        });

        return response()->json([
            'success' => true,
            'message' => 'Jualan berhasil ditambahkan',
            'data' => new ProfileProductResource($pasar),
        ], 201);
    }

    public function destroy(Request $request, $id)
    {
        return DB::transaction(fn () => $this->deleteActivePost($request, $id));
    }

    private function deleteActivePost(Request $request, $id)
    {
        $pasar = Pasar::lockForUpdate()->find($id);
        
        if (!$pasar) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        if ($pasar->foto) {
            abort_unless((int) $pasar->user_id === (int) $request->user()->id, 403);
            $this->deleteFotoFromCloudinary($pasar->foto);
        }

        abort_unless((int) $pasar->user_id === (int) $request->user()->id, 403);
        $pasar->delete();

        return response()->json(['message' => 'Data jualan berhasil dihapus'], 200);
    }

    public function update(Request $request, $id)
    {
        return DB::transaction(fn () => $this->updateActivePost($request, $id));
    }

    private function updateActivePost(Request $request, $id)
    {
        $pasar = Pasar::lockForUpdate()->find($id);
        if ($pasar) {
            abort_unless((int) $pasar->user_id === (int) $request->user()->id, 403);
        }
        
        if (!$pasar) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan'], 404);
        }

        $data = $request->validate([
            'nama_ikan' => 'required|string|max:255',
            'harga' => 'required|numeric|min:0|max:999999999',
            'deskripsi' => 'required|string|max:2000',
            'nomor_wa' => 'required|string|max:20',
            ...$this->locationRules(),
            'stok' => 'nullable|integer|min:0|max:999999999',
            'kategori' => ['nullable', 'string', Rule::in(array_keys(Pasar::KATEGORI_OPTIONS))],
            'tipe_penjualan' => ['nullable', 'string', Rule::in(array_keys(Pasar::TIPE_PENJUALAN_OPTIONS))],
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        if ($request->hasFile('foto')) {
            if ($pasar->foto) {
                $this->deleteFotoFromCloudinary($pasar->foto);
            }
            $pasar->foto = $this->uploadFotoToCloudinary($request->file('foto'), 'samudera/pasar-fotos');
        }

        $pasar->nama_ikan = $request->nama_ikan;
        $pasar->harga = $request->harga;
        $pasar->deskripsi = $request->deskripsi;
        $pasar->nomor_wa = $request->nomor_wa;
        $location = $this->saleLocation($data);
        if (!isset($location['latitude']) && $pasar->latitude !== null && $pasar->lokasi !== $location['lokasi']) {
            // An older APK changed the text: the previous pin no longer describes this location.
            $location += ['latitude' => null, 'longitude' => null];
        }
        $pasar->fill($location);

        if ($request->filled('stok')) {
            $pasar->stok = $request->stok;
        }
        if ($request->filled('kategori')) {
            $pasar->kategori = $request->kategori;
        }
        if ($request->filled('tipe_penjualan')) {
            if ($pasar->tipe_penjualan !== $request->tipe_penjualan) {
                $pasar->satuan_jual = null;
            }
            $pasar->tipe_penjualan = $request->tipe_penjualan;
        }

        $pasar->save();

        return response()->json([
            'success' => true,
            'message' => 'Jualan berhasil diperbarui',
            'data' => new ProfileProductResource($pasar),
        ], 200);
    }
}
