<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MarketOrderResource;
use App\Models\Pasar;
use App\Models\PreOrder;
use App\Support\InboxNotifications;
use App\Support\MarketPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PreOrderController extends Controller
{
    private const SUMMARY_RELATIONS = ['pasar:id,user_id,nama_ikan', 'user:id,name,phone'];

    private const DETAIL_RELATIONS = ['pasar:id,user_id,nama_ikan,nomor_wa', 'pasar.user:id,name,phone', 'user:id,name,phone'];

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', PreOrder::class);

        $data = $request->validate([
            'pasar_id' => ['required', 'integer'],
            'total_tonase' => ['required', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
            'tgl_pengambilan' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'status_bayar' => ['missing'],
            'user_id' => ['missing'],
            'confirmed_at' => ['missing'],
        ]);

        $order = DB::transaction(function () use ($data, $request): PreOrder {
            $product = Pasar::where('tipe_penjualan', 'grosir')->lockForUpdate()->find($data['pasar_id']);
            if ($product === null) {
                throw ValidationException::withMessages(['pasar_id' => 'Produk grosir tidak tersedia.']);
            }
            abort_if((int) $product->user_id === (int) $request->user()->id, 422, 'Tidak dapat memesan produk sendiri.');

            $order = new PreOrder($data);
            $order->user()->associate($request->user());
            $order->pasar()->associate($product);
            $order->save();
            InboxNotifications::order($order, $product->user_id, 'placed', "Pesanan baru untuk {$product->nama_ikan}.");

            return $order;
        });

        return response()->json([
            'success' => true,
            'message' => 'Pre-order berhasil dibuat',
            'data' => new MarketOrderResource($order->load('pasar:id,user_id,nama_ikan')),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewHistory', PreOrder::class);

        return response()->json([
            'success' => true,
            'message' => 'Riwayat pre-order berhasil diambil',
            'data' => PreOrder::forParticipant($request->user())->with(self::SUMMARY_RELATIONS)
                ->latest()->orderByDesc('id')->paginate(20)
                ->through(fn (PreOrder $order) => MarketOrderResource::make($order)->resolve($request)),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $id): JsonResponse
    {
        // Scope before lookup, including admins: no mobile access to unrelated orders.
        $order = PreOrder::forParticipant($request->user())->with(self::DETAIL_RELATIONS)->find($id);
        if ($order === null) {
            return response()->json(['message' => 'Not Found'], 404);
        }

        Gate::authorize('view', $order);
        return response()->json([
            'success' => true,
            'message' => 'Detail pre-order berhasil diambil',
            'data' => MarketOrderResource::make($order)->withReceiptDetails(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function confirm(Request $request, string $id): JsonResponse
    {
        abort_if($request->all() !== [], 422, 'Konfirmasi tidak menerima parameter.');
        $query = PreOrder::forSeller($request->user())->whereKey($id);
        return $this->orderResponse(InboxNotifications::confirmOrder($query));
    }

    public function markPaid(Request $request, string $id): JsonResponse
    {
        abort_if($request->all() !== [], 422, 'Konfirmasi pembayaran tidak menerima parameter.');
        $order = MarketPayment::markPaid(PreOrder::forSeller($request->user())->whereKey($id));

        return $this->orderResponse($order);
    }

    private function orderResponse(PreOrder $order): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => MarketOrderResource::make($order->load(self::DETAIL_RELATIONS))->withReceiptDetails(),
        ])->header('Cache-Control', 'private, no-store');
    }
}
