<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MarketOrderResource;
use App\Models\Pasar;
use App\Models\RetailOrder;
use App\Support\InboxNotifications;
use App\Support\MarketPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RetailOrderController extends Controller
{
    private const BUYER_RELATION = 'buyer:id,name,phone';

    private function fields(Request $request, array $rules): array
    {
        abort_if(array_diff(array_keys($request->all()), array_keys($rules)) !== [], 422, 'Parameter tidak dikenal.');
        return $request->validate($rules);
    }

    public function offer(Request $request, int $id)
    {
        $data = $this->fields($request, ['satuan_jual'=>'required|in:kg,ekor,kemasan','harga'=>'required|integer|between:1,999999999']);
        return DB::transaction(function () use ($request,$id,$data) {
            $product = Pasar::where('user_id',$request->user()->id)->lockForUpdate()->findOrFail($id);
            abort_unless($product->tipe_penjualan === 'eceran', 422);
            $product->satuan_jual = $data['satuan_jual'];
            $product->harga = $data['harga'];
            $product->save();
            return response()->json(['success'=>true,'data'=>$product]);
        });
    }

    public function store(Request $request)
    {
        $data = $this->fields($request, ['pasar_id'=>'required|integer|min:1','jumlah'=>['required','string','regex:/^(?:0|[1-9]\d{0,5})(?:\.\d{1,3})?$/D'],
            'expected_unit'=>'required|in:kg,ekor,kemasan','expected_price'=>'required|integer|between:1,999999999']);
        return DB::transaction(function () use ($data,$request) {
            $p = Pasar::lockForUpdate()->findOrFail($data['pasar_id']);
            abort_if($p->user_id == $request->user()->id, 403);
            abort_unless($p->tipe_penjualan === 'eceran' && $p->satuan_jual === $data['expected_unit'] && $p->harga === (int)$data['expected_price'], 409, 'Penawaran berubah. Muat ulang Pasar.');
            $parts = explode('.', $data['jumlah']);
            abort_if($p->satuan_jual !== 'kg' && count($parts) !== 1, 422, 'Jumlah harus bulat.');
            $scaled = 1000*(int)$parts[0] + (int) str_pad($parts[1] ?? '', 3,'0');
            abort_if($scaled === 0, 422);
            $total = intdiv($scaled*$p->harga + 500, 1000);
            abort_if($total < 1, 422, 'Total kurang dari satu rupiah.');
            $order = new RetailOrder();
            $order->forceFill(['buyer_id'=>$request->user()->id,'seller_id'=>$p->user_id,'pasar_id'=>$p->id,'nama_ikan'=>$p->nama_ikan,
                'satuan_jual'=>$p->satuan_jual,'harga_satuan'=>$p->harga,'jumlah'=>$data['jumlah'],'total_harga'=>$total])->save();
            InboxNotifications::order($order, $p->user_id, 'placed', "Pesanan baru untuk {$p->nama_ikan}.");
            return response()->json(['success' => true, 'data' => new MarketOrderResource($order->refresh())], 201);
        });
    }

    public function index(Request $request)
    {
        $request->validate(['page'=>'sometimes|integer|between:1,1000000']);
        $orders = RetailOrder::forParticipant($request->user())->with(self::BUYER_RELATION)
            ->orderByDesc('id')->paginate(20)
            ->through(fn (RetailOrder $order) => MarketOrderResource::make($order)->resolve($request));

        return response()->json(['success' => true, 'data' => $orders])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $id)
    {
        return $this->orderResponse(RetailOrder::forParticipant($request->user())->findOrFail($id));
    }

    public function confirm(Request $request, int $id)
    {
        $this->fields($request, []);
        $query = RetailOrder::forSeller($request->user())->whereKey($id);
        return $this->orderResponse(InboxNotifications::confirmOrder($query));
    }

    public function markPaid(Request $request, int $id)
    {
        $this->fields($request, []);

        return $this->orderResponse(MarketPayment::markPaid(
            RetailOrder::forSeller($request->user())->whereKey($id),
        ));
    }

    private function orderResponse(RetailOrder $order)
    {
        return response()->json([
            'success' => true,
            'data' => MarketOrderResource::make($order->load([
                self::BUYER_RELATION, 'seller:id,name,phone', 'pasar:id,user_id,nomor_wa',
            ]))->withReceiptDetails(),
        ])->header('Cache-Control', 'private, no-store');
    }
}
