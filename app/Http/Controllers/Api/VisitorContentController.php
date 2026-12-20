<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostDetailResource;
use App\Models\FishType;
use App\Models\Pasar;
use App\Models\Post;
use App\Models\Stock;
use Illuminate\Http\Request;

class VisitorContentController extends Controller
{
    private const FISH_FIELDS = [
        'id', 'name', 'image', 'image_url', 'fcr_ratio', 'harvest_duration_days',
        'market_price_per_kg', 'standard_density_per_m2', 'survival_rate', 'feed_price_per_kg',
    ];

    public function fishTypes()
    {
        return response()->json(['status' => 'success', 'data' => FishType::all()->map(
            fn (FishType $fish) => $fish->only(self::FISH_FIELDS)
        )]);
    }

    public function stocks()
    {
        return $this->response(Stock::with('fishType')->latest()->get()->map(fn (Stock $stock) => [
            ...$stock->only(['id', 'fish_type_id', 'pengepul_name', 'location', 'amount_kg']),
            'fish_type' => $stock->fishType?->only(['id', 'name', 'image', 'image_url']),
        ]));
    }

    public function posts()
    {
        return $this->response(PostDetailResource::collection(Post::latest()->get()));
    }

    public function pasars()
    {
        return $this->response(Pasar::with('user:id,name')->latest()->get()->map($this->product(...)));
    }

    public function pasar(Request $request, string $id)
    {
        abort_unless(filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false, 404);

        return $this->response($this->product(Pasar::with('user:id,name')->findOrFail($id)));
    }

    private function product(Pasar $item): array
    {
        return [
            ...$item->only(['id', 'nama_ikan', 'deskripsi', 'harga', 'satuan_jual', 'foto',
                'lokasi', 'stok', 'kategori', 'tipe_penjualan']),
            'user' => $item->user ? ['name' => $item->user->name] : null,
            'sale_point' => $item->latitude !== null && $item->longitude !== null
                ? ['lat' => $item->latitude, 'lng' => $item->longitude] : null,
        ];
    }

    private function response(mixed $data)
    {
        return response()->json(['success' => true, 'data' => $data]);
    }
}